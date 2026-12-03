import { FormField } from '@/components/form-field';
import { Button } from '@/components/ui/button';
import { useTrans } from '@/hooks/use-trans';
import AuthLayout from '@/layouts/auth-layout';
import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEventHandler } from 'react';

export default function ResetPassword({ token, email }: { token: string; email: string }) {
    const { t } = useTrans();
    const { data, setData, post, processing, errors, reset } = useForm({ token, email, password: '', password_confirmation: '' });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('password.store'), { onFinish: () => reset('password', 'password_confirmation') });
    };

    return (
        <AuthLayout title={t('auth.reset_title')} description={t('auth.reset_description')}>
            <form className="flex flex-col gap-6" onSubmit={submit} noValidate>
                <FormField id="email" type="email" label={t('auth.email')} autoComplete="email" value={data.email} readOnly error={errors.email} />
                <FormField
                    id="password"
                    type="password"
                    label={t('auth.new_password')}
                    required
                    autoFocus
                    autoComplete="new-password"
                    value={data.password}
                    onChange={(e) => setData('password', e.target.value)}
                    error={errors.password}
                />
                <FormField
                    id="password_confirmation"
                    type="password"
                    label={t('auth.password_confirmation')}
                    required
                    autoComplete="new-password"
                    value={data.password_confirmation}
                    onChange={(e) => setData('password_confirmation', e.target.value)}
                    error={errors.password_confirmation}
                />
                <Button type="submit" className="w-full" disabled={processing}>
                    {processing && <LoaderCircle className="animate-spin" />}
                    {t('auth.reset')}
                </Button>
            </form>
        </AuthLayout>
    );
}
