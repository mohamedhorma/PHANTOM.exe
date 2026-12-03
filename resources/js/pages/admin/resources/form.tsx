import { FieldGroup } from '@/components/admin/field-input';
import { MediaCacheProvider } from '@/components/admin/media-picker';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useTrans } from '@/hooks/use-trans';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/format';
import { type BreadcrumbItem } from '@/types';
import { type FieldSchema, type FieldValues, type LocaleMeta, type MediaItem, type ResourceMeta } from '@/types/admin';
import { type FormDataConvertible } from '@inertiajs/core';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { ExternalLink, LoaderCircle, Save, Trash2 } from 'lucide-react';
import { type FormEvent, useState } from 'react';

interface ResourceFormProps {
    resource: ResourceMeta;
    fields: FieldSchema[];
    values: FieldValues;
    media: Record<number, MediaItem>;
    record: { id: number; label: string; url: string | null; updated_at: string | null } | null;
    locales: LocaleMeta[];
}

/**
 * Create / edit page of any admin resource, generated from the server's field schema.
 * Remounted after each save, so the form shows the values as the server stored them.
 */
export default function ResourceFormPage(props: ResourceFormProps) {
    return <ResourceForm key={`${props.record?.id ?? 'new'}-${props.record?.updated_at ?? ''}`} {...props} />;
}

function ResourceForm({ resource, fields, values, media, record }: ResourceFormProps) {
    const { t, locale } = useTrans();
    const form = useForm<Record<string, FormDataConvertible>>(values as Record<string, FormDataConvertible>);
    const [deleting, setDeleting] = useState(false);
    const [processing, setProcessing] = useState(false);

    const listUrl = route('admin.resources.index', resource.key);
    const title = record ? record.label : t('admin.newItem', { name: resource.singular });
    const breadcrumbs: BreadcrumbItem[] = [
        { title: t('nav.content'), href: route('admin.index') },
        { title: resource.title, href: listUrl },
        { title, href: '#' },
    ];

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const options = { preserveScroll: true };
        if (record) {
            form.put(route('admin.resources.update', [resource.key, record.id]), options);
        } else {
            form.post(route('admin.resources.store', resource.key), options);
        }
    };

    const errorCount = Object.keys(form.errors).length;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`${title} · ${resource.title}`} />

            <MediaCacheProvider initial={media}>
                <form onSubmit={submit} className="mx-auto w-full max-w-4xl space-y-6 p-4 md:p-6" noValidate>
                    <PageHeader
                        title={title}
                        description={
                            record?.updated_at
                                ? t('admin.updatedAt', { date: formatDate(record.updated_at, locale, { dateStyle: 'medium', timeStyle: 'short' }) })
                                : resource.description
                        }
                        actions={
                            <>
                                {record?.url && (
                                    <Button variant="outline" size="sm" asChild>
                                        <a href={record.url} target="_blank" rel="noreferrer">
                                            <ExternalLink />
                                            {t('admin.view')}
                                        </a>
                                    </Button>
                                )}
                                {record && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        className="hover:text-destructive"
                                        onClick={() => setDeleting(true)}
                                    >
                                        <Trash2 />
                                        {t('common.delete')}
                                    </Button>
                                )}
                            </>
                        }
                    />

                    {errorCount > 0 && (
                        <p className="border-destructive/40 bg-destructive/5 text-destructive rounded-md border px-4 py-3 text-sm" role="alert">
                            {t('admin.formErrors', { count: errorCount })}
                        </p>
                    )}

                    <Card>
                        <CardContent>
                            <FieldGroup
                                fields={fields}
                                values={form.data}
                                onChange={(next) => form.setData(next as Record<string, FormDataConvertible>)}
                                errors={form.errors as Record<string, string>}
                            />
                        </CardContent>
                    </Card>

                    <div className="bg-background/90 sticky bottom-0 flex items-center justify-end gap-2 border-t py-3 backdrop-blur">
                        <Button variant="ghost" asChild>
                            <Link href={listUrl}>{t('common.cancel')}</Link>
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing ? <LoaderCircle className="animate-spin" /> : <Save />}
                            {record ? t('common.save') : t('common.create')}
                        </Button>
                    </div>
                </form>
            </MediaCacheProvider>

            {record && (
                <ConfirmDialog
                    open={deleting}
                    onOpenChange={setDeleting}
                    onConfirm={() =>
                        router.delete(route('admin.resources.destroy', [resource.key, record.id]), {
                            onStart: () => setProcessing(true),
                            onFinish: () => setProcessing(false),
                        })
                    }
                    title={t('admin.deleteTitle', { name: record.label })}
                    description={t('admin.deleteConfirm')}
                    confirmText={t('common.delete')}
                    destructive
                    processing={processing}
                />
            )}
        </AppLayout>
    );
}
