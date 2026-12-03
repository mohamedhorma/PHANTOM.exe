import { type SharedData } from '@/types';

/**
 * The server renders <html lang dir> on first load. Inertia visits swap the
 * page without reloading, so keep both attributes in step with the props.
 */
export function syncDocumentLanguage({ locale, dir }: Pick<SharedData, 'locale' | 'dir'>) {
    document.documentElement.lang = locale;
    document.documentElement.dir = dir;
}
