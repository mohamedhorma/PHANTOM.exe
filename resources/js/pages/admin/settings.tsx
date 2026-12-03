import { MediaCacheProvider, MediaPicker } from '@/components/admin/media-picker';
import { TranslatableInput } from '@/components/admin/translatable-input';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useTrans } from '@/hooks/use-trans';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type Mode } from '@/types';
import { type MediaItem } from '@/types/admin';
import { Head, router, useForm } from '@inertiajs/react';
import { LoaderCircle, Plus, RotateCcw, Trash2 } from 'lucide-react';
import { type FormEvent, type ReactNode, useState } from 'react';

type Colors = Record<string, string>;

interface SettingsProps {
    settings: {
        identity: { name: Record<string, string>; tagline: Record<string, string>; logo: number | null };
        modes: Record<Mode, boolean>;
        gamification: { enabled: boolean; leaderboard: boolean; level_thresholds: number[] };
        offline: { enabled: boolean; missions: boolean };
        theme: { preset: string; font: string; radius: string; colors: { light: Colors; dark: Colors } };
    };
    logo: MediaItem | null;
    options: { presets: string[]; fonts: string[]; tokens: string[] };
}

type Group = keyof SettingsProps['settings'];

/** One card per settings group, each saved on its own. */
export default function SiteSettings({ settings, logo, options }: SettingsProps) {
    const { t } = useTrans();
    const breadcrumbs: BreadcrumbItem[] = [{ title: t('nav.siteSettings'), href: route('admin.settings.edit') }];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={t('nav.siteSettings')} />

            <MediaCacheProvider initial={logo ? { [logo.id]: logo } : {}}>
                <div className="mx-auto w-full max-w-4xl space-y-6 p-4 md:p-6">
                    <PageHeader title={t('nav.siteSettings')} description={t('admin.settings.description')} />
                    <IdentityCard initial={settings.identity} />
                    <ModesCard initial={settings.modes} />
                    <GamificationCard initial={settings.gamification} />
                    <OfflineCard initial={settings.offline} />
                    <ThemeCard initial={settings.theme} options={options} />
                </div>
            </MediaCacheProvider>
        </AppLayout>
    );
}

function SettingsCard({ group, onSubmit, processing, children }: { group: Group; onSubmit: () => void; processing: boolean; children: ReactNode }) {
    const { t } = useTrans();
    const [resetting, setResetting] = useState(false);

    const submit = (e: FormEvent) => {
        e.preventDefault();
        onSubmit();
    };

    return (
        <Card>
            <form onSubmit={submit} noValidate>
                <CardHeader>
                    <CardTitle>{t(`admin.settings.${group}.title`)}</CardTitle>
                    <CardDescription>{t(`admin.settings.${group}.description`)}</CardDescription>
                </CardHeader>
                <CardContent className="space-y-5 pt-6">{children}</CardContent>
                <CardFooter className="justify-between gap-2 pt-6">
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        disabled={resetting}
                        onClick={() =>
                            window.confirm(t('admin.settings.resetConfirm')) &&
                            router.delete(route('admin.settings.reset', group), {
                                preserveScroll: true,
                                onStart: () => setResetting(true),
                                onFinish: () => setResetting(false),
                            })
                        }
                    >
                        <RotateCcw />
                        {t('admin.settings.reset')}
                    </Button>
                    <Button type="submit" disabled={processing}>
                        {processing && <LoaderCircle className="animate-spin" />}
                        {t('common.save')}
                    </Button>
                </CardFooter>
            </form>
        </Card>
    );
}

function IdentityCard({ initial }: { initial: SettingsProps['settings']['identity'] }) {
    const { t } = useTrans();
    const form = useForm(initial);

    return (
        <SettingsCard
            group="identity"
            processing={form.processing}
            onSubmit={() => form.put(route('admin.settings.update', 'identity'), { preserveScroll: true })}
        >
            <div className="grid gap-2">
                <Label htmlFor="identity-name">
                    {t('admin.settings.name')} <span className="text-destructive">*</span>
                </Label>
                <TranslatableInput
                    id="identity-name"
                    value={form.data.name}
                    onChange={(name) => form.setData('name', name)}
                    invalid={Boolean(form.errors.name)}
                />
                <InputError message={form.errors.name} />
            </div>
            <div className="grid gap-2">
                <Label htmlFor="identity-tagline">{t('admin.settings.tagline')}</Label>
                <TranslatableInput id="identity-tagline" value={form.data.tagline} onChange={(tagline) => form.setData('tagline', tagline)} />
                <InputError message={form.errors.tagline} />
            </div>
            <div className="grid gap-2">
                <Label htmlFor="identity-logo">{t('admin.settings.logo')}</Label>
                <MediaPicker
                    id="identity-logo"
                    value={form.data.logo}
                    onChange={(logo) => form.setData('logo', logo)}
                    types={['image', 'svg']}
                    invalid={Boolean(form.errors.logo)}
                />
                <InputError message={form.errors.logo} />
            </div>
        </SettingsCard>
    );
}

function ModesCard({ initial }: { initial: Record<Mode, boolean> }) {
    const { t } = useTrans();
    const form = useForm(initial);
    const modes = Object.keys(initial) as Mode[];

    return (
        <SettingsCard
            group="modes"
            processing={form.processing}
            onSubmit={() => form.put(route('admin.settings.update', 'modes'), { preserveScroll: true })}
        >
            <div className="grid gap-3 sm:grid-cols-2">
                {modes.map((mode) => (
                    <label key={mode} htmlFor={`mode-${mode}`} className="hover:bg-muted/50 flex cursor-pointer gap-3 rounded-lg border p-4">
                        <Checkbox
                            id={`mode-${mode}`}
                            checked={form.data[mode]}
                            onCheckedChange={(checked) => form.setData(mode, checked === true)}
                            className="mt-0.5"
                        />
                        <span className="space-y-1">
                            <span className="block font-medium">{t(`admin.settings.modeNames.${mode}`)}</span>
                            <span className="text-muted-foreground block text-sm">{t(`admin.settings.modeHelp.${mode}`)}</span>
                        </span>
                    </label>
                ))}
            </div>
            <InputError message={(form.errors as Record<string, string>).modes} />
        </SettingsCard>
    );
}

function GamificationCard({ initial }: { initial: SettingsProps['settings']['gamification'] }) {
    const { t } = useTrans();
    const form = useForm({ ...initial, level_thresholds: initial.level_thresholds.join(', ') });
    const errors = form.errors as Record<string, string>;
    const thresholdError = errors.level_thresholds ?? Object.entries(errors).find(([key]) => key.startsWith('level_thresholds.'))?.[1];

    return (
        <SettingsCard
            group="gamification"
            processing={form.processing}
            onSubmit={() => {
                form.transform((data) => ({
                    ...data,
                    level_thresholds: data.level_thresholds
                        .split(/[\s,;]+/)
                        .filter(Boolean)
                        .map((value) => Number(value)),
                }));
                form.put(route('admin.settings.update', 'gamification'), { preserveScroll: true });
            }}
        >
            {(['enabled', 'leaderboard'] as const).map((key) => (
                <div key={key} className="flex items-start gap-2">
                    <Checkbox
                        id={`gamification-${key}`}
                        checked={form.data[key]}
                        onCheckedChange={(checked) => form.setData(key, checked === true)}
                        className="mt-0.5"
                    />
                    <div className="space-y-0.5">
                        <Label htmlFor={`gamification-${key}`}>{t(`admin.settings.gamificationFields.${key}`)}</Label>
                        <p className="text-muted-foreground text-xs">{t(`admin.settings.gamificationHelp.${key}`)}</p>
                    </div>
                </div>
            ))}
            <div className="grid gap-2">
                <Label htmlFor="gamification-thresholds">{t('admin.settings.gamificationFields.level_thresholds')}</Label>
                <Input
                    id="gamification-thresholds"
                    inputMode="numeric"
                    value={form.data.level_thresholds}
                    onChange={(e) => form.setData('level_thresholds', e.target.value)}
                    aria-invalid={Boolean(thresholdError)}
                />
                <p className="text-muted-foreground text-xs">{t('admin.settings.gamificationHelp.level_thresholds')}</p>
                <InputError message={thresholdError} />
            </div>
        </SettingsCard>
    );
}

function OfflineCard({ initial }: { initial: SettingsProps['settings']['offline'] }) {
    const { t } = useTrans();
    const form = useForm(initial);

    return (
        <SettingsCard
            group="offline"
            processing={form.processing}
            onSubmit={() => form.put(route('admin.settings.update', 'offline'), { preserveScroll: true })}
        >
            {(['enabled', 'missions'] as const).map((key) => (
                <div key={key} className="flex items-start gap-2">
                    <Checkbox
                        id={`offline-${key}`}
                        checked={form.data[key]}
                        disabled={key === 'missions' && !form.data.enabled}
                        onCheckedChange={(checked) => form.setData(key, checked === true)}
                        className="mt-0.5"
                    />
                    <div className="space-y-0.5">
                        <Label htmlFor={`offline-${key}`}>{t(`admin.settings.offlineFields.${key}`)}</Label>
                        <p className="text-muted-foreground text-xs">{t(`admin.settings.offlineHelp.${key}`)}</p>
                    </div>
                </div>
            ))}
        </SettingsCard>
    );
}

function ThemeCard({ initial, options }: { initial: SettingsProps['settings']['theme']; options: SettingsProps['options'] }) {
    const { t } = useTrans();
    const toRows = (colors: Colors) => Object.entries(colors).map(([token, value]) => ({ token, value }));
    const form = useForm({ ...initial, rows: { light: toRows(initial.colors.light), dark: toRows(initial.colors.dark) } });
    const errors = form.errors as Record<string, string>;

    const submit = () => {
        form.transform(({ rows, ...data }) => ({
            ...data,
            colors: {
                light: Object.fromEntries(rows.light.filter((row) => row.token).map((row) => [row.token, row.value])),
                dark: Object.fromEntries(rows.dark.filter((row) => row.token).map((row) => [row.token, row.value])),
            },
        }));
        form.put(route('admin.settings.update', 'theme'), { preserveScroll: true });
    };

    const select = (id: string, value: string, values: string[], onChange: (value: string) => void, labelPrefix?: string) => (
        <Select value={value} onValueChange={onChange}>
            <SelectTrigger id={id}>
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                {values.map((option) => (
                    <SelectItem key={option} value={option}>
                        {labelPrefix ? t(`${labelPrefix}.${option}`) : option}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );

    return (
        <SettingsCard group="theme" processing={form.processing} onSubmit={submit}>
            <div className="grid gap-4 sm:grid-cols-3">
                <div className="grid gap-2">
                    <Label htmlFor="theme-preset">{t('admin.settings.preset')}</Label>
                    {select('theme-preset', form.data.preset, options.presets, (preset) => form.setData('preset', preset), 'admin.settings.presets')}
                    <InputError message={errors.preset} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="theme-font">{t('admin.settings.font')}</Label>
                    {select('theme-font', form.data.font, options.fonts, (font) => form.setData('font', font), 'admin.settings.fonts')}
                    <InputError message={errors.font} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="theme-radius">{t('admin.settings.radius')}</Label>
                    <Input
                        id="theme-radius"
                        value={form.data.radius}
                        onChange={(e) => form.setData('radius', e.target.value)}
                        placeholder="0.5rem"
                        aria-invalid={Boolean(errors.radius)}
                    />
                    <InputError message={errors.radius} />
                </div>
            </div>

            {(['light', 'dark'] as const).map((scheme) => {
                const rows = form.data.rows[scheme];
                const setRows = (next: typeof rows) => form.setData('rows', { ...form.data.rows, [scheme]: next });

                return (
                    <fieldset key={scheme} className="space-y-2">
                        <legend className="text-sm font-medium">{t(`admin.settings.colors.${scheme}`)}</legend>
                        <p className="text-muted-foreground text-xs">{t('admin.settings.colorsHelp')}</p>
                        {rows.map((row, index) => {
                            const error = errors[`colors.${scheme}.${row.token}`];
                            const update = (patch: Partial<typeof row>) =>
                                setRows(rows.map((current, i) => (i === index ? { ...current, ...patch } : current)));

                            return (
                                <div key={index} className="space-y-1">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <div className="w-48">
                                            {select(
                                                `color-${scheme}-${index}`,
                                                row.token,
                                                options.tokens.filter((token) => token === row.token || !rows.some((r) => r.token === token)),
                                                (token) => update({ token }),
                                            )}
                                        </div>
                                        <input
                                            type="color"
                                            value={/^#[0-9a-f]{6}$/i.test(row.value) ? row.value : '#000000'}
                                            onChange={(e) => update({ value: e.target.value })}
                                            className="h-9 w-12 cursor-pointer rounded-md border p-1"
                                            aria-label={row.token}
                                        />
                                        <Input
                                            value={row.value}
                                            onChange={(e) => update({ value: e.target.value })}
                                            className="w-56"
                                            placeholder="#7c3aed / hsl(…)"
                                            aria-invalid={Boolean(error)}
                                        />
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            className="size-8"
                                            onClick={() => setRows(rows.filter((_, i) => i !== index))}
                                            aria-label={t('common.delete')}
                                        >
                                            <Trash2 />
                                        </Button>
                                    </div>
                                    <InputError message={error} />
                                </div>
                            );
                        })}
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() => {
                                const token = options.tokens.find((candidate) => !rows.some((r) => r.token === candidate));
                                if (token) setRows([...rows, { token, value: '' }]);
                            }}
                        >
                            <Plus />
                            {t('admin.settings.addColor')}
                        </Button>
                    </fieldset>
                );
            })}
        </SettingsCard>
    );
}
