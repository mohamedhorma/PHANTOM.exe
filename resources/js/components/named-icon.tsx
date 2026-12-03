import {
    Award,
    BookOpen,
    Circle,
    Clapperboard,
    Compass,
    Download,
    FileText,
    Flag,
    Folder,
    Footprints,
    Image,
    Info,
    Landmark,
    Languages,
    LayoutGrid,
    LayoutList,
    ListOrdered,
    type LucideIcon,
    Map as MapIcon,
    MapPin,
    Mountain,
    Newspaper,
    Puzzle,
    Settings,
    Star,
    Target,
    Trophy,
    UserRound,
    Users,
} from 'lucide-react';

/**
 * Icons that content may name (navigation, badges, map locations). Listing
 * them explicitly keeps the bundle small; add an entry when content needs one.
 */
const icons: Record<string, LucideIcon> = {
    'layout-grid': LayoutGrid,
    'layout-list': LayoutList,
    target: Target,
    'book-open': BookOpen,
    map: MapIcon,
    'map-pin': MapPin,
    newspaper: Newspaper,
    trophy: Trophy,
    users: Users,
    'user-round': UserRound,
    award: Award,
    compass: Compass,
    flag: Flag,
    footprints: Footprints,
    info: Info,
    landmark: Landmark,
    mountain: Mountain,
    puzzle: Puzzle,
    star: Star,
    'file-text': FileText,
    folder: Folder,
    image: Image,
    languages: Languages,
    settings: Settings,
    'list-ordered': ListOrdered,
    clapperboard: Clapperboard,
    download: Download,
};

/** Names offered by the admin icon picker. */
export const iconNames = Object.keys(icons);

export function namedIcon(name: string | null | undefined, fallback: LucideIcon = Circle): LucideIcon {
    return (name && icons[name]) || fallback;
}
