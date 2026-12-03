/** Shapes sent by the engine's controllers (see app/Http/Controllers/{Platform,Story,Map,Portal}). */

export type MissionType = 'quiz' | 'reading' | 'puzzle' | 'exploration' | 'interactive' | 'upload' | 'external' | 'custom';
export type Difficulty = 'easy' | 'medium' | 'hard';
export type MissionStatus = 'available' | 'completed' | 'locked';

export interface MissionProgress {
    status: 'in_progress' | 'completed' | 'failed';
    best_score: number | null;
    attempts: number;
    started_at: string | null;
    completed_at: string | null;
}

export interface QuizQuestion {
    id: string;
    prompt: string | null;
    options: { id: string; label: string | null }[];
}

/** Public mission config: answers are never included. Fields depend on the type. */
export interface MissionConfig {
    // quiz
    questions?: QuizQuestion[];
    multiple?: Record<string, boolean>;
    pass_percent?: number;
    // puzzle
    hint?: string | null;
    // upload
    types?: string[];
    accept?: string[];
    max_kb?: number;
    // external
    url?: string;
    [key: string]: unknown;
}

export interface Mission {
    id: number;
    slug: string;
    title: string | null;
    description: string | null;
    instructions: string | null;
    type: MissionType;
    difficulty: Difficulty;
    xp_reward: number;
    time_limit_seconds: number | null;
    config?: MissionConfig;
    locked: boolean;
    progress: MissionProgress | null;
}

export interface MediaFile {
    url: string;
    type: string;
    mime: string;
    alt: string;
    width: number | null;
    height: number | null;
}

export interface ContentBlock {
    id: number;
    type: string;
    data: Record<string, unknown> & { media?: MediaFile | null };
}

export interface ArticleCard {
    slug: string;
    title: string | null;
    excerpt: string | null;
    category: { slug: string; name: string | null } | null;
    cover: MediaFile | null;
    published_at: string | null;
}

export interface LeaderboardEntry {
    rank: number;
    user_id: number;
    name: string;
    xp: number;
    level: number;
}
