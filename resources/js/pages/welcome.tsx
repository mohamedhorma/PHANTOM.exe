import AppLogoIcon from '@/components/app-logo-icon';
import AppearanceToggleDropdown from '@/components/appearance-dropdown';
import { LanguageSwitcher } from '@/components/language-switcher';
import { Button } from '@/components/ui/button';
import { useTrans } from '@/hooks/use-trans';
import { type Mode, type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, BookOpen, LayoutList, type LucideIcon, Map as MapIcon, Newspaper } from 'lucide-react';

/** Entry point of each presentation mode; only enabled modes are shown. */
const modeLinks: { mode: Mode; route: string; icon: LucideIcon }[] = [
    { mode: 'platform', route: 'missions.index', icon: LayoutList },
    { mode: 'story', route: 'story.index', icon: BookOpen },
    { mode: 'map', route: 'map.index', icon: MapIcon },
    { mode: 'portal', route: 'portal.index', icon: Newspaper },
];

/**
 * Public home page, built only from the identity and mode settings, so it
 * follows whatever the event is about without code changes.
 */
export default function Welcome() {
    const { auth, identity, modes } = usePage<SharedData>().props;
    const { t } = useTrans();
    const signedIn = !!auth.user;
    const entries = modeLinks.filter((entry) => modes[entry.mode]);
    const target = (name: string) => (signedIn ? route(name) : route('login'));

    return (
        <div className="bg-background text-foreground flex min-h-svh flex-col">
            <Head title={t('home.title')} />

            <a href="#main-content" className="skip-link">
                {t('common.skip_to_content')}
            </a>

            <header className="mx-auto flex w-full max-w-6xl items-center gap-2 px-4 py-3 md:px-6">
                <Link href={route('home')} className="flex min-w-0 items-center gap-2 rounded-md font-semibold">
                    {identity.logo ? (
                        <img src={identity.logo} alt="" className="size-8 rounded-md object-contain" />
                    ) : (
                        <span className="bg-primary text-primary-foreground flex size-8 shrink-0 items-center justify-center rounded-md">
                            <AppLogoIcon className="size-5 fill-current" aria-hidden />
                        </span>
                    )}
                    <span className="truncate">{identity.name}</span>
                </Link>
                <nav className="ms-auto flex items-center gap-1">
                    <LanguageSwitcher />
                    <AppearanceToggleDropdown />
                    {signedIn ? (
                        <Button asChild size="sm" className="ms-1">
                            <Link href={route('dashboard')}>{t('nav.dashboard')}</Link>
                        </Button>
                    ) : (
                        <Button asChild size="sm" variant="ghost" className="ms-1">
                            <Link href={route('login')}>{t('auth.login')}</Link>
                        </Button>
                    )}
                </nav>
            </header>

            <main id="main-content" className="flex-1">
                <section className="mx-auto flex max-w-3xl flex-col items-center gap-6 px-4 py-16 text-center md:py-24">
                    <h1 className="text-4xl font-semibold tracking-tight text-balance md:text-5xl">{identity.name}</h1>
                    {identity.tagline && <p className="text-muted-foreground max-w-xl text-lg text-balance">{identity.tagline}</p>}
                    <div className="flex flex-wrap justify-center gap-3">
                        {signedIn ? (
                            <Button asChild size="lg">
                                <Link href={route('dashboard')}>
                                    {t('home.continue')} <ArrowRight className="rtl:-scale-x-100" />
                                </Link>
                            </Button>
                        ) : (
                            <>
                                <Button asChild size="lg">
                                    <Link href={route('register')}>
                                        {t('home.start')} <ArrowRight className="rtl:-scale-x-100" />
                                    </Link>
                                </Button>
                                <Button asChild size="lg" variant="outline">
                                    <Link href={route('login')}>{t('auth.login')}</Link>
                                </Button>
                            </>
                        )}
                    </div>
                </section>

                {entries.length > 0 && (
                    <section aria-labelledby="explore" className="mx-auto max-w-6xl px-4 pb-20 md:px-6">
                        <h2 id="explore" className="text-muted-foreground mb-4 text-sm font-medium tracking-wide uppercase">
                            {t('home.explore')}
                        </h2>
                        <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            {entries.map(({ mode, route: name, icon: Icon }) => (
                                <li key={mode}>
                                    <Link
                                        href={target(name)}
                                        className="bg-card hover:border-primary/50 group flex h-full flex-col gap-3 rounded-xl border p-5 transition-colors"
                                    >
                                        <span className="bg-primary/10 text-primary flex size-10 items-center justify-center rounded-lg">
                                            <Icon className="size-5" aria-hidden />
                                        </span>
                                        <span className="font-semibold">{t(`nav.${mode === 'platform' ? 'missions' : mode}`)}</span>
                                        <span className="text-muted-foreground text-sm">{t(`home.modes.${mode}`)}</span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
            </main>

            <footer className="text-muted-foreground border-t py-6 text-center text-sm">{identity.name}</footer>
        </div>
    );
}
