import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Card } from '@/components/ui/card';
import { useTrans } from '@/hooks/use-trans';
import AppLayout from '@/layouts/app-layout';
import { type MediaFile } from '@/types/engine';
import { Head, Link } from '@inertiajs/react';
import { Map as MapIcon } from 'lucide-react';

interface MapCard {
    slug: string;
    title: string | null;
    description: string | null;
    background: MediaFile | null;
    locations: number;
}

/** Shown only when several maps are published (one map opens directly). */
export default function MapIndex({ maps }: { maps: MapCard[] }) {
    const { t } = useTrans();

    return (
        <AppLayout breadcrumbs={[{ title: t('map.title'), href: route('map.index') }]}>
            <Head title={t('map.title')} />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader title={t('map.title')} description={t('map.description')} />

                {maps.length > 0 ? (
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        {maps.map((map) => (
                            <Link key={map.slug} href={route('map.show', map.slug)} prefetch className="group focus-visible:outline-none">
                                <Card className="group-hover:border-primary/50 group-focus-visible:ring-ring overflow-hidden py-0 transition-colors group-focus-visible:ring-2">
                                    <div className="from-primary/20 to-secondary/20 aspect-video bg-gradient-to-br">
                                        {map.background && <img src={map.background.url} alt="" loading="lazy" className="size-full object-cover" />}
                                    </div>
                                    <div className="space-y-1 p-4">
                                        <h2 className="font-semibold">{map.title}</h2>
                                        <p className="text-muted-foreground text-sm">{t('map.locations', { count: map.locations })}</p>
                                    </div>
                                </Card>
                            </Link>
                        ))}
                    </div>
                ) : (
                    <EmptyState icon={MapIcon} title={t('map.empty')} />
                )}
            </div>
        </AppLayout>
    );
}
