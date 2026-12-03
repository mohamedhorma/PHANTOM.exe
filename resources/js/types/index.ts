import { LucideIcon } from 'lucide-react';

export type Role = 'admin' | 'editor' | 'user';

export interface Auth {
    user: User;
    can: {
        manageContent: boolean;
        manageSettings: boolean;
        manageUsers: boolean;
    };
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavGroup {
    title: string;
    items: NavItem[];
}

export interface NavItem {
    title: string;
    url: string;
    icon?: LucideIcon | null;
    isActive?: boolean;
}

export interface LocaleOption {
    code: string;
    name: string;
    dir: 'ltr' | 'rtl';
}

/** Nested interface strings from lang/{locale}/ui.php. */
export interface Translations {
    [key: string]: string | Translations;
}

export type Mode = 'platform' | 'story' | 'map' | 'portal';

/** One entry of the server-built navigation (see App\Services\Navigation). */
export interface NavEntry {
    key: string;
    title: string;
    url: string;
    /** Lucide icon name, resolved by components/nav-icon.tsx. */
    icon: string;
}

export interface Identity {
    name: string;
    tagline: string | null;
    logo: string | null;
}

export interface GamificationSummary {
    level: number;
    xp: number;
    current_level_xp: number;
    next_level_xp: number | null;
    progress: number;
    badges: number;
}

export interface MissionResult {
    passed: boolean;
    score: number | null;
    feedback: Record<string, unknown>;
    status: 'in_progress' | 'completed' | 'failed';
    xp_awarded: number;
    badges: { slug: string; name: string; icon: string | null }[];
    duplicate: boolean;
}

export interface AppNotification {
    id: string;
    kind: 'badge' | 'level' | string;
    icon: string | null;
    text: string;
    read: boolean;
    created_at: string | null;
}

export interface NotificationsSummary {
    unread: number;
    items: AppNotification[];
}

export interface SharedData {
    name: string;
    identity: Identity;
    modes: Record<Mode | 'gamification' | 'leaderboard' | 'offline' | 'offline_missions', boolean>;
    navigation: { main: NavEntry[]; admin: NavEntry[] };
    gamification: GamificationSummary | null;
    notifications: NotificationsSummary | null;
    auth: Auth;
    locale: string;
    dir: 'ltr' | 'rtl';
    locales: LocaleOption[];
    translations: Translations;
    flash: {
        success: string | null;
        error: string | null;
        missionResult: MissionResult | null;
    };
    [key: string]: unknown;
}

export interface User {
    id: number;
    name: string;
    email: string;
    role: Role;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown; // This allows for additional properties...
}

/** Laravel LengthAwarePaginator serialised to JSON. */
export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url?: string | null;
    next_page_url?: string | null;
}

/** Query state of a server-driven table, echoed back by the controller. */
export interface TableQuery {
    search: string;
    sort: string | null;
    direction: 'asc' | 'desc' | null;
    per_page: number;
    filter: Record<string, string>;
}
