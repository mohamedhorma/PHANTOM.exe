import { ContentBlocks } from '@/components/content/content-blocks';
import { SaveOfflineButton } from '@/components/offline/save-offline-button';
import { PageHeader } from '@/components/page-header';
import AppLayout from '@/layouts/app-layout';
import { type ContentBlock, type MediaFile } from '@/types/engine';
import { Head } from '@inertiajs/react';

interface PageShowProps {
    page: { slug: string; title: string | null; excerpt: string | null; cover: MediaFile | null; blocks: ContentBlock[] };
}

/** A content page (about, rules, help...). */
export default function PageShow({ page }: PageShowProps) {
    return (
        <AppLayout breadcrumbs={[{ title: page.title ?? '', href: route('pages.show', page.slug) }]}>
            <Head title={page.title ?? ''} />

            <article className="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-6 p-4 md:p-6">
                {page.cover && <img src={page.cover.url} alt={page.cover.alt} className="aspect-[21/9] w-full rounded-xl border object-cover" />}
                <PageHeader title={page.title ?? ''} description={page.excerpt} />
                <SaveOfflineButton title={page.title ?? ''} kind="page" content={page} />
                <ContentBlocks blocks={page.blocks} />
            </article>
        </AppLayout>
    );
}
