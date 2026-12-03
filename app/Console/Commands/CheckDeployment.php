<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use App\Services\Modes;
use Illuminate\Console\Command;
use Illuminate\Database\Migrations\Migrator;
use Throwable;

/**
 * Pre-flight checklist for a deployment: run `php artisan engine:check`
 * after each deploy; it exits with an error when something would break the site.
 */
class CheckDeployment extends Command
{
    protected $signature = 'engine:check';

    protected $description = 'Check that the application is ready to serve (configuration, database, files, assets)';

    /** @var list<array{0: string, 1: string, 2: string}> */
    private array $rows = [];

    public function handle(Migrator $migrator): int
    {
        $production = app()->isProduction();
        $url = (string) config('app.url');
        $local = (bool) preg_match('#^https?://(localhost|127\.0\.0\.1)(:\d+)?(/|$)#', $url);

        $this->check('Application key', config('app.key') ? null : 'APP_KEY is empty: run php artisan key:generate', true);
        $this->check('Debug mode', $production && config('app.debug') ? 'APP_DEBUG=true in production shows error details to visitors' : null, true);
        $this->check('HTTPS', ! $local && ! str_starts_with($url, 'https://') ? "APP_URL is {$url}: browsers only install the offline app over HTTPS" : null);

        try {
            $files = array_keys($migrator->getMigrationFiles([database_path('migrations'), ...$migrator->paths()]));
            $ran = $migrator->repositoryExists() ? $migrator->getRepository()->getRan() : [];
            $pending = count(array_diff($files, $ran));
            $this->check('Database', $pending > 0 ? "{$pending} migration(s) pending: run php artisan migrate --force" : null, true);
            $this->check('Administrator', User::query()->where('role', Role::Admin)->exists() ? null : 'no administrator yet: php artisan engine:admin you@example.org');
        } catch (Throwable $e) {
            $this->check('Database', 'cannot connect: '.$e->getMessage(), true);
        }

        $publicDisk = config('engine.media.disk') === 'public';
        $this->check('Storage link', $publicDisk && ! file_exists(public_path('storage')) ? 'public/storage is missing: run php artisan storage:link (uploaded media would not load)' : null, true);
        foreach (['storage' => storage_path(), 'storage/logs' => storage_path('logs'), 'bootstrap/cache' => base_path('bootstrap/cache')] as $label => $path) {
            $this->check("Writable {$label}", is_writable($path) ? null : 'not writable by PHP', true);
        }

        $this->check('Front-end build', is_file(public_path('build/manifest.json')) ? null : 'public/build is missing: run npm ci && npm run build', true);
        $this->check('Optimized', $production && ! app()->configurationIsCached() ? 'run php artisan optimize for faster responses' : null);
        $this->check('Mail', $production && in_array(config('mail.default'), ['log', 'array'], true) ? 'MAIL_MAILER='.config('mail.default').': password reset emails are not sent' : null);
        $this->check('Image resizing', extension_loaded('gd') ? null : 'the gd extension is missing: large photos are stored as uploaded');

        try {
            $modes = app(Modes::class)->toArray();
            $this->rows[] = ['Presentation modes', '<info>OK</info>', implode(', ', array_keys(array_filter(array_intersect_key($modes, array_flip(Modes::ALL)))))];
        } catch (Throwable) {
            // already reported by the database check
        }

        $this->table(['Check', 'Status', 'Details'], $this->rows);

        if (collect($this->rows)->contains(fn (array $row) => str_contains($row[1], 'FAIL'))) {
            $this->error('Some checks failed.');

            return self::FAILURE;
        }

        $this->info('Ready.');

        return self::SUCCESS;
    }

    /** No problem is a pass; otherwise a failure (blocking) or a warning. */
    private function check(string $name, ?string $problem, bool $blocking = false): void
    {
        $this->rows[] = [$name, match (true) {
            $problem === null => '<info>OK</info>',
            $blocking => '<error>FAIL</error>',
            default => '<comment>WARN</comment>',
        }, $problem ?? ''];
    }
}
