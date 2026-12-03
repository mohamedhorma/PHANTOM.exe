import { FormField } from '@/components/form-field';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { useTrans } from '@/hooks/use-trans';
import AuthLayout from '@/layouts/auth-layout';
import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEventHandler } from 'react';

export default function Register() {
    const { t } = useTrans();
    const { data, setData, post, processing, errors, reset } = useForm({ name: '', email: '', password: '', password_confirmation: '' });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('register'), { onFinish: () => reset('password', 'password_confirmation') });
    };

    return (
        <AuthLayout title={t('auth.register_title')} description={t('auth.register_description')}>
            <form className="flex flex-col gap-6" onSubmit={submit} noValidate>
                <FormField
                    id="name"
                    label={t('auth.name')}
                    placeholder={t('auth.name_placeholder')}
                    required
                    autoFocus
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
                    {t('auth.create_account')}
                </Button>

                <p className="text-muted-foreground text-center text-sm">
                    {t('auth.have_account')} <TextLink href={route('login')}>{t('auth.login')}</TextLink>
                </p>
            </form>
        </AuthLayout>
    );
}
