import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { type Identity } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { Ban, Clock, FileQuestion, type LucideIcon, RotateCcw, ServerCrash, Wrench } from 'lucide-react';

interface ErrorProps {
    status: 403 | 404 | 429 | 500 | 503;
    title: string;
    text: string;
    labels: { home: string; reload: string };
    site: Identity;
}

const icons: Record<ErrorProps['status'], LucideIcon> = { 403: Ban, 404: FileQuestion, 429: Clock, 500: ServerCrash, 503: Wrench };

/**
 * HTTP error page (see App\Http\ErrorPage). Its texts come as props, so it
 * works even when the error happened before the shared data was prepared.
 */
export default function ErrorPage({ status, title, text, labels, site }: ErrorProps) {
    const Icon = icons[status] ?? ServerCrash;
    const retryable = status === 429 || status >= 500;

    return (
        <main className="bg-background text-foreground flex min-h-svh flex-col items-center justify-center gap-6 p-6 text-center">
            <Head title={title} />
            <span className="bg-muted text-muted-foreground flex size-16 items-center justify-center rounded-2xl">
                <Icon className="size-8" aria-hidden />
            </span>
            <div className="max-w-md space-y-2">
                <p className="text-muted-foreground text-sm font-medium tabular-nums">{status}</p>
                <h1 className="text-2xl font-semibold tracking-tight">{title}</h1>
                <p className="text-muted-foreground">{text}</p>
            </div>
            <div className="flex flex-wrap justify-center gap-3">
                {retryable && (
                    <Button variant="outline" onClick={() => window.location.reload()}>
                        <RotateCcw /> {labels.reload}
                    </Button>
                )}
                <Button asChild>
                    <Link href="/">{labels.home}</Link>
                </Button>
            </div>
            <p className="text-muted-foreground mt-8 flex items-center gap-2 text-sm">
                {site.logo ? (
                    <img src={site.logo} alt="" className="size-5 rounded object-contain" />
                ) : (
                    <AppLogoIcon className="size-4 fill-current" aria-hidden />
                )}
                {site.name}
            </p>
        </main>
    );
}
