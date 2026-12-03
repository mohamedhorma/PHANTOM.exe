import { FormField } from '@/components/form-field';
import HeadingSmall from '@/components/heading-small';
import { SavedIndicator } from '@/components/saved-indicator';
import { Button } from '@/components/ui/button';
import { useTrans } from '@/hooks/use-trans';
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { Head, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEventHandler, useRef } from 'react';

export default function Password() {
    const { t } = useTrans();
    const passwordInput = useRef<HTMLInputElement>(null);
    const currentPasswordInput = useRef<HTMLInputElement>(null);
    const { data, setData, errors, put, reset, processing, recentlySuccessful } = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const updatePassword: FormEventHandler = (e) => {
        e.preventDefault();
        put(route('password.update'), {
            preserveScroll: true,
            onSuccess: () => reset(),
            onError: (errors) => {
                if (errors.password) {
                    reset('password', 'password_confirmation');
                    passwordInput.current?.focus();
                }
                if (errors.current_password) {
                    reset('current_password');
                    currentPasswordInput.current?.focus();
                }
            },
        });
    };

    return (
        <AppLayout breadcrumbs={[{ title: t('settings.password'), href: route('password.edit') }]}>
            <Head title={t('settings.password')} />

            <SettingsLayout>
                <div className="space-y-6">
                    <HeadingSmall title={t('account.password_title')} description={t('account.password_description')} />

                    <form onSubmit={updatePassword} className="space-y-6" noValidate>
                        <FormField
                            ref={currentPasswordInput}
                            id="current_password"
                            type="password"
                            label={t('auth.current_password')}
                            autoComplete="current-password"
                            value={data.current_password}
                            onChange={(e) => setData('current_password', e.target.value)}
                            error={errors.current_password}
                        />
                        <FormField
                            ref={passwordInput}
                            id="password"
                            type="password"
                            label={t('auth.new_password')}
                            autoComplete="new-password"
                            value={data.password}
                            onChange={(e) => setData('password', e.target.value)}
                            error={errors.password}
                        />
                        <FormField
                            id="password_confirmation"
                            type="password"
                            label={t('auth.password_confirmation')}
                            autoComplete="new-password"
                            value={data.password_confirmation}
                            onChange={(e) => setData('password_confirmation', e.target.value)}
                            error={errors.password_confirmation}
                        />

                        <div className="flex items-center gap-4">
                            <Button disabled={processing}>
                                {processing && <LoaderCircle className="animate-spin" />}
                                {t('account.save_password')}
                            </Button>
                            <SavedIndicator show={recentlySuccessful} />
                        </div>
                    </form>
                </div>
            </SettingsLayout>
        </AppLayout>
    );
}
