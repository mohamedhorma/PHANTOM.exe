import DeleteUser from '@/components/delete-user';
import { FormField } from '@/components/form-field';
import HeadingSmall from '@/components/heading-small';
import { SavedIndicator } from '@/components/saved-indicator';
import { StatusMessage } from '@/components/status-message';
import { Button } from '@/components/ui/button';
import { useTrans } from '@/hooks/use-trans';
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { type SharedData } from '@/types';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEventHandler } from 'react';

export default function Profile({ mustVerifyEmail, status }: { mustVerifyEmail: boolean; status?: string }) {
    const { auth } = usePage<SharedData>().props;
    const { t } = useTrans();
    const { data, setData, patch, errors, processing, recentlySuccessful } = useForm({ name: auth.user.name, email: auth.user.email });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        patch(route('profile.update'), { preserveScroll: true });
    };

    return (
        <AppLayout breadcrumbs={[{ title: t('settings.profile'), href: route('profile.edit') }]}>
            <Head title={t('settings.profile')} />

            <SettingsLayout>
                <div className="space-y-6">
                    <HeadingSmall title={t('account.profile_title')} description={t('account.profile_description')} />

                    <form onSubmit={submit} className="space-y-6" noValidate>
                        <FormField
                            id="name"
                            label={t('auth.name')}
                            required
                            autoComplete="name"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            error={errors.name}
                        />
                        <FormField
                            id="email"
                            type="email"
                            label={t('auth.email')}
                            required
                            autoComplete="username"
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                            error={errors.email}
                        />

                        {mustVerifyEmail && auth.user.email_verified_at === null && (
                            <div className="space-y-2 text-sm">
                                <p>
                                    {t('account.unverified')}{' '}
                                    <Link
                                        href={route('verification.send')}
                                        method="post"
                                        as="button"
                                        className="text-primary rounded-sm underline underline-offset-4"
                                    >
                                        {t('account.resend_verification')}
                                    </Link>
                                </p>
                                {status === 'verification-link-sent' && <StatusMessage>{t('account.verification_sent')}</StatusMessage>}
                            </div>
                        )}

                        <div className="flex items-center gap-4">
                            <Button disabled={processing}>
                                {processing && <LoaderCircle className="animate-spin" />}
                                {t('common.save')}
                            </Button>
                            <SavedIndicator show={recentlySuccessful} />
                        </div>
                    </form>
                </div>

                <DeleteUser />
            </SettingsLayout>
        </AppLayout>
    );
}
