import { namedIcon } from '@/components/named-icon';
import { PageHeader } from '@/components/page-header';
import { StatsCard } from '@/components/stats-card';
import { Card } from '@/components/ui/card';
import { useTrans } from '@/hooks/use-trans';
import AppLayout from '@/layouts/app-layout';
import { formatNumber } from '@/lib/format';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { type ResourceMeta } from '@/types/admin';
import { Head, Link, usePage } from '@inertiajs/react';
import { FileStack, Image, Languages, Settings, Users } from 'lucide-react';

interface OverviewProps {
    groups: { key: string; items: (ResourceMeta & { count: number })[] }[];
    stats: { users: number; submissions: number; media: number };
}

/** Administration home: every content type by module, plus shortcuts to site-wide tools. */
export default function AdminOverview({ groups, stats }: OverviewProps) {
    const { t, locale } = useTrans();
    const { auth } = usePage<SharedData>().props;
    const breadcrumbs: BreadcrumbItem[] = [{ title: t('nav.content'), href: route('admin.index') }];

    const tools = [
        { href: route('admin.media.index'), title: t('nav.media'), icon: Image, show: true },
        { href: route('admin.translations.index'), title: t('nav.translations'), icon: Languages, show: auth.can.manageSettings },
        { href: route('admin.settings.edit'), title: t('nav.siteSettings'), icon: Settings, show: auth.can.manageSettings },
        { href: route('admin.users.index'), title: t('nav.users'), icon: Users, show: auth.can.manageUsers },
    ].filter((tool) => tool.show);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={t('admin.overview.title')} />

            <div className="space-y-8 p-4 md:p-6">
                <PageHeader title={t('admin.overview.title')} description={t('admin.overview.description')} />

                <div className="grid gap-4 sm:grid-cols-3">
                    <StatsCard title={t('admin.overview.users')} value={formatNumber(stats.users, locale)} icon={Users} />
                    <StatsCard title={t('admin.overview.submissions')} value={formatNumber(stats.submissions, locale)} icon={FileStack} />
                    <StatsCard title={t('admin.overview.media')} value={formatNumber(stats.media, locale)} icon={Image} />
                </div>

                {groups.map((group) => (
                    <section key={group.key} className="space-y-3" aria-labelledby={`group-${group.key}`}>
                        <h2 id={`group-${group.key}`} className="text-lg font-semibold">
                            {t(`admin.groups.${group.key}`)}
                        </h2>
                        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            {group.items.map((item) => {
                                const Icon = namedIcon(item.icon);
                                return (
                                    <Link key={item.key} href={route('admin.resources.index', item.key)} className="group focus-visible:outline-none">
                                        <Card className="group-hover:border-primary/50 group-focus-visible:ring-ring h-full flex-row items-start gap-3 p-4 transition-colors group-focus-visible:ring-2">
                                            <div className="bg-primary/10 text-primary flex size-10 shrink-0 items-center justify-center rounded-lg">
                                                <Icon className="size-5" aria-hidden />
                                            </div>
                                            <div className="min-w-0 flex-1">
                                                <div className="flex items-baseline justify-between gap-2">
                                                    <p className="font-medium">{item.title}</p>
                                                    <span className="text-muted-foreground text-sm tabular-nums">
                                                        {formatNumber(item.count, locale)}
                                                    </span>
                                                </div>
                                                <p className="text-muted-foreground line-clamp-2 text-sm">{item.description}</p>
                                            </div>
                                        </Card>
                                    </Link>
                                );
                            })}
                        </div>
                    </section>
                ))}

                <section className="space-y-3" aria-labelledby="group-tools">
                    <h2 id="group-tools" className="text-lg font-semibold">
                        {t('admin.groups.site')}
                    </h2>
                    <div className="flex flex-wrap gap-2">
                        {tools.map((tool) => (
                            <Link
                                key={tool.href}
                                href={tool.href}
                                className="hover:bg-muted inline-flex items-center gap-2 rounded-lg border px-4 py-2 text-sm font-medium transition-colors"
                            >
                                <tool.icon className="size-4" aria-hidden />
                                {tool.title}
                            </Link>
                        ))}
                    </div>
                </section>
            </div>
        </AppLayout>
    );
}
