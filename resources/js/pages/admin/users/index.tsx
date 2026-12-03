import { ConfirmDialog } from '@/components/confirm-dialog';
import { type Column, DataTable } from '@/components/data-table/data-table';
import { type FilterConfig } from '@/components/data-table/data-table-filters';
import Heading from '@/components/heading';
import { type FieldConfig, type FormValues, ResourceFormDialog } from '@/components/resource-form-dialog';
import { StatsCard } from '@/components/stats-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useTrans } from '@/hooks/use-trans';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type Paginated, type Role, type SharedData, type TableQuery } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import { MailCheck, Pencil, Plus, ShieldCheck, Trash2, Users } from 'lucide-react';
import { useState } from 'react';

interface UserRow {
    id: number;
    name: string;
    email: string;
    role: Role;
    verified: boolean;
    created_at: string | null;
}

interface UsersPageProps {
    users: Paginated<UserRow>;
    query: TableQuery;
    perPageOptions: number[];
    stats: { total: number; admins: number; verified: number };
}

type Editing = { mode: 'create' } | { mode: 'edit'; user: UserRow } | null;

export default function UsersIndex({ users, query, perPageOptions, stats }: UsersPageProps) {
    const { t } = useTrans();
    const { auth } = usePage<SharedData>().props;
    const [editing, setEditing] = useState<Editing>(null);
    const [deleting, setDeleting] = useState<UserRow | null>(null);
    const [processing, setProcessing] = useState(false);

    const breadcrumbs: BreadcrumbItem[] = [{ title: t('users.title'), href: route('admin.users.index') }];
    const roleOptions = (['admin', 'editor', 'user'] as const).map((role) => ({ value: role, label: t(`users.roles.${role}`) }));

    const columns: Column<UserRow>[] = [
        { key: 'id', header: '#', sortable: true, className: 'w-16 tabular-nums' },
        {
            key: 'name',
            header: t('users.name'),
            sortable: true,
            hideable: false,
            cell: (user) => (
                <div className="min-w-0">
                    <div className="truncate font-medium">{user.name}</div>
                    <div className="text-muted-foreground truncate text-xs">{user.email}</div>
                </div>
            ),
        },
        {
            key: 'role',
            header: t('users.role'),
            sortable: true,
            cell: (user) => <Badge variant={user.role === 'user' ? 'secondary' : 'default'}>{t(`users.roles.${user.role}`)}</Badge>,
        },
        {
            key: 'verified',
            header: t('users.status'),
            cell: (user) => <Badge variant="outline">{user.verified ? t('users.verified') : t('users.unverified')}</Badge>,
        },
        { key: 'created_at', header: t('users.joined'), sortable: true, className: 'tabular-nums' },
        {
            key: 'actions',
            header: t('common.actions'),
            hideable: false,
            className: 'w-24 text-end',
            cell: (user) => (
                <div className="flex justify-end gap-1">
                    <Button
                        variant="ghost"
                        size="icon"
                        className="size-8"
                        onClick={() => setEditing({ mode: 'edit', user })}
                        aria-label={t('common.edit')}
                        title={t('common.edit')}
                    >
                        <Pencil />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        className="hover:text-destructive size-8"
                        onClick={() => setDeleting(user)}
                        disabled={user.id === auth.user.id}
                        aria-label={t('common.delete')}
                        title={t('common.delete')}
                    >
                        <Trash2 />
                    </Button>
                </div>
            ),
        },
    ];

    const filters: FilterConfig[] = [
        { key: 'role', type: 'select', label: t('users.role'), placeholder: t('users.allRoles'), options: roleOptions },
        {
            key: 'verified',
            type: 'select',
            label: t('users.status'),
            placeholder: t('users.allStatuses'),
            options: [
                { value: '1', label: t('users.verified') },
                { value: '0', label: t('users.unverified') },
            ],
        },
    ];

    const isEdit = editing?.mode === 'edit';
    const fields: FieldConfig[] = [
        { name: 'name', label: t('users.name'), type: 'text', required: true, autoComplete: 'off' },
        { name: 'email', label: t('users.email'), type: 'email', required: true, autoComplete: 'off' },
        { name: 'role', label: t('users.role'), type: 'select', options: roleOptions, required: true, half: true },
        {
            name: 'password',
            label: t('users.password'),
            type: 'password',
            required: !isEdit,
            autoComplete: 'new-password',
            hint: isEdit ? t('users.passwordKeep') : undefined,
            half: true,
        },
    ];

    const initialValues: FormValues = isEdit
        ? { name: editing.user.name, email: editing.user.email, role: editing.user.role, password: '' }
        : { name: '', email: '', role: 'user', password: '' };

    const confirmDelete = () => {
        if (!deleting) return;
        router.delete(route('admin.users.destroy', deleting.id), {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                setDeleting(null);
            },
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={t('users.title')} />

            <div className="space-y-6 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading title={t('users.title')} description={t('users.description')} />
                    <Button onClick={() => setEditing({ mode: 'create' })}>
                        <Plus />
                        {t('users.new')}
                    </Button>
                </div>

                <div className="grid gap-4 sm:grid-cols-3">
                    <StatsCard title={t('users.stats.total')} value={stats.total} icon={Users} />
                    <StatsCard title={t('users.stats.admins')} value={stats.admins} icon={ShieldCheck} />
                    <StatsCard title={t('users.stats.verified')} value={stats.verified} icon={MailCheck} />
                </div>

                <DataTable
                    columns={columns}
                    paginator={users}
                    query={query}
                    perPageOptions={perPageOptions}
                    filters={filters}
                    searchPlaceholder={t('users.searchPlaceholder')}
                />
            </div>

            <ResourceFormDialog
                open={editing !== null}
                onOpenChange={(open) => !open && setEditing(null)}
                title={isEdit ? t('users.edit') : t('users.create')}
                fields={fields}
                initialValues={initialValues}
                method={isEdit ? 'put' : 'post'}
                url={isEdit ? route('admin.users.update', editing.user.id) : route('admin.users.store')}
                submitText={isEdit ? t('common.update') : t('common.create')}
            />

            <ConfirmDialog
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                onConfirm={confirmDelete}
                title={t('users.delete')}
                description={deleting ? t('users.deleteConfirm', { name: deleting.name }) : undefined}
                confirmText={t('common.delete')}
                destructive
                processing={processing}
            />
        </AppLayout>
    );
}
