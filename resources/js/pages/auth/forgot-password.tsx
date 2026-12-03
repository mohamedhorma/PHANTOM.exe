import { FormField } from '@/components/form-field';
import { StatusMessage } from '@/components/status-message';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { useTrans } from '@/hooks/use-trans';
import AuthLayout from '@/layouts/auth-layout';
import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEventHandler } from 'react';

export default function ForgotPassword({ status }: { status?: string }) {
    const { t } = useTrans();
    const { data, setData, post, processing, errors } = useForm({ email: '' });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('password.email'));
    };

    return (
        <AuthLayout title={t('auth.forgot_title')} description={t('auth.forgot_description')}>
            <StatusMessage>{status}</StatusMessage>

            <form className="flex flex-col gap-6" onSubmit={submit} noValidate>
                <FormField
                    id="email"
                    type="email"
                    label={t('auth.email')}
                    required
                    autoFocus
                    autoComplete="email"
                    inputMode="email"
                    value={data.email}
                    onChange={(e) => setData('email', e.target.value)}
                    error={errors.email}
                />
                <Button className="w-full" disabled={processing}>
                    {processing && <LoaderCircle className="animate-spin" />}
                    {t('auth.send_link')}
                </Button>
            </form>

            <p className="text-center text-sm">
                <TextLink href={route('login')}>{t('auth.back_to_login')}</TextLink>
            </p>
        </AuthLayout>
    );
}
