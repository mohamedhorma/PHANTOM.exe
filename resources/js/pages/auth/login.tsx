import { FormField } from '@/components/form-field';
import { StatusMessage } from '@/components/status-message';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { useTrans } from '@/hooks/use-trans';
import AuthLayout from '@/layouts/auth-layout';
import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEventHandler } from 'react';

interface LoginProps {
    status?: string;
    canResetPassword: boolean;
    /** Local development only: account pre-filled from .env (config engine.demo_login). */
    demo: { email: string; password: string | null } | null;
}

export default function Login({ status, canResetPassword, demo }: LoginProps) {
    const { t } = useTrans();
    const { data, setData, post, processing, errors, reset } = useForm({
        email: demo?.email ?? '',
        password: demo?.password ?? '',
        remember: false as boolean,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('login'), { onFinish: () => reset('password') });
    };

    return (
        <AuthLayout title={t('auth.login_title')} description={t('auth.login_description')}>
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
                <FormField
                    id="password"
                    type="password"
                    label={t('auth.password')}
                    required
                    autoComplete="current-password"
                    value={data.password}
                    onChange={(e) => setData('password', e.target.value)}
                    error={errors.password}
                    aside={canResetPassword && <TextLink href={route('password.request')}>{t('auth.forgot')}</TextLink>}
                />

                <div className="flex items-center gap-3">
                    <Checkbox id="remember" checked={data.remember} onCheckedChange={(checked) => setData('remember', checked === true)} />
                    <Label htmlFor="remember">{t('auth.remember')}</Label>
                </div>

                <Button type="submit" className="w-full" disabled={processing}>
                    {processing && <LoaderCircle className="animate-spin" />}
                    {t('auth.login')}
                </Button>

                <p className="text-muted-foreground text-center text-sm">
                    {t('auth.no_account')} <TextLink href={route('register')}>{t('auth.register')}</TextLink>
                </p>
            </form>
        </AuthLayout>
    );
}
