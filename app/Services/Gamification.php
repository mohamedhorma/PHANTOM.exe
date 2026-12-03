<?php

namespace App\Services;

use App\Enums\ProgressStatus;
use App\Models\Badge;
use App\Models\MissionProgress;
use App\Models\StoryProgress;
use App\Models\User;
use App\Models\XpTransaction;
use App\Notifications\BadgeEarned;
use App\Notifications\LevelReached;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * XP, levels, badges and the leaderboard. Progress is always recorded;
 * the gamification setting only decides whether the interface shows it, so
 * switching it on later loses nothing.
 */
class Gamification
{
    public function __construct(private readonly Settings $settings) {}

    /**
     * Award XP once per (user, source). Returns the XP actually added (0 if already awarded).
     */
    public function award(User $user, int $amount, Model $source, string $reason): int
    {
        if ($amount === 0) {
            return 0;
        }

        $before = $this->xp($user);

        // INSERT ... ON CONFLICT DO NOTHING (or IGNORE): a duplicate never raises an
        // error, which on PostgreSQL would abort the caller's whole transaction.
        $inserted = XpTransaction::query()->insertOrIgnore([
            'user_id' => $user->id,
            'amount' => $amount,
            'source_type' => $source->getMorphClass(),
            'source_id' => $source->getKey(),
            'reason' => $reason,
            'created_at' => now(),
        ]);

        if ($inserted === 0) {
            return 0;
        }

        $level = $this->level($before + $amount)['level'];
        if ($level > $this->level($before)['level'] && $this->settings->get('gamification.enabled')) {
            $user->notify(new LevelReached($level));
        }

        return $amount;
    }

    public function xp(User $user): int
    {
        return (int) $user->xpTransactions()->sum('amount');
    }

    /**
     * @return array{level: int, xp: int, current_level_xp: int, next_level_xp: int|null, progress: float}
     */
    public function level(int $xp): array
    {
        $thresholds = collect($this->settings->get('gamification.level_thresholds', []))->map(fn ($v) => (int) $v)->sort()->values();

        $reached = $thresholds->filter(fn (int $threshold) => $xp >= $threshold);
        $floor = (int) ($reached->last() ?? 0);
        $next = $thresholds->first(fn (int $threshold) => $xp < $threshold);

        return [
            'level' => $reached->count() + 1,
            'xp' => $xp,
            'current_level_xp' => $floor,
            'next_level_xp' => $next,
            'progress' => $next === null ? 1.0 : round(($xp - $floor) / max(1, $next - $floor), 3),
        ];
    }

    /**
     * Award every badge whose criteria the user now meets.
     *
     * @return Collection<int, Badge> newly awarded badges
     */
    public function evaluateBadges(User $user): Collection
    {
        $owned = $user->badges()->pluck('badges.id');
        $candidates = Badge::query()->whereNotIn('id', $owned)->get();

        if ($candidates->isEmpty()) {
            return collect();
        }

        $xp = $this->xp($user);
        $completed = MissionProgress::query()
            ->where('mission_progress.user_id', $user->id)
            ->where('mission_progress.status', ProgressStatus::Completed)
            ->join('missions', 'missions.id', '=', 'mission_progress.mission_id')
            ->pluck('missions.slug');

        $stories = $candidates->contains(fn (Badge $badge) => ($badge->criteria['type'] ?? null) === 'story')
            ? StoryProgress::query()
                ->where('story_progress.user_id', $user->id)
                ->whereNotNull('story_progress.completed_at')
                ->join('stories', 'stories.id', '=', 'story_progress.story_id')
                ->pluck('stories.slug')
            : collect();

        $earned = $candidates->filter(fn (Badge $badge) => match ($badge->criteria['type'] ?? null) {
            'xp' => $xp >= (int) ($badge->criteria['min'] ?? PHP_INT_MAX),
            'missions_completed' => $completed->count() >= (int) ($badge->criteria['min'] ?? PHP_INT_MAX),
            'mission' => $completed->contains($badge->criteria['slug'] ?? null),
            'story' => $stories->contains($badge->criteria['slug'] ?? null),
            default => false,
        });

        $notify = (bool) $this->settings->get('gamification.enabled');
        foreach ($earned as $badge) {
            $user->badges()->syncWithoutDetaching([$badge->id => ['awarded_at' => now()]]);

            if ($notify) {
                $user->notify(new BadgeEarned($badge));
            }
        }

        return $earned->values();
    }

    /**
     * @return list<array{rank: int, user_id: int, name: string, xp: int, level: int}>
     */
    public function leaderboard(int $limit = 10): array
    {
        return XpTransaction::query()
            ->join('users', 'users.id', '=', 'xp_transactions.user_id')
            ->selectRaw('xp_transactions.user_id, users.name, SUM(xp_transactions.amount) as total_xp')
            ->groupBy('xp_transactions.user_id', 'users.name')
            ->orderByDesc('total_xp')
            ->orderBy('xp_transactions.user_id')
            ->limit($limit)
            ->get()
            ->values()
            ->map(fn ($row, int $index) => [
                'rank' => $index + 1,
                'user_id' => (int) $row->user_id,
                'name' => $row->name,
                'xp' => (int) $row->total_xp,
                'level' => $this->level((int) $row->total_xp)['level'],
            ])
            ->all();
    }

    /** 1-based rank among players with XP (ties share the better rank); null without XP. */
    public function rank(User $user): ?int
    {
        $xp = $this->xp($user);

        if ($xp === 0) {
            return null;
        }

        $ahead = XpTransaction::query()
            ->select('user_id')
            ->groupBy('user_id')
            ->havingRaw('SUM(amount) > ?', [$xp])
            ->get()
            ->count();

        return $ahead + 1;
    }

    /**
     * Compact summary for the page shell.
     *
     * @return array{level: int, xp: int, current_level_xp: int, next_level_xp: int|null, progress: float, badges: int}
     */
    public function summary(User $user): array
    {
        return [...$this->level($this->xp($user)), 'badges' => $user->badges()->count()];
    }
}
