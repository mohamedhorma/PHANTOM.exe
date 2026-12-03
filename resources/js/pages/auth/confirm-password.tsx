import { FormField } from '@/components/form-field';
import { Button } from '@/components/ui/button';
import { useTrans } from '@/hooks/use-trans';
import AuthLayout from '@/layouts/auth-layout';
import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEventHandler } from 'react';

export default function ConfirmPassword() {
    const { t } = useTrans();
    const { data, setData, post, processing, errors, reset } = useForm({ password: '' });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('password.confirm'), { onFinish: () => reset('password') });
    };

    return (
        <AuthLayout title={t('auth.confirm_title')} description={t('auth.confirm_description')}>
            <form className="flex flex-col gap-6" onSubmit={submit} noValidate>
                <FormField
                    id="password"
                    type="password"
                    label={t('auth.password')}
                    required
                    autoFocus
                    autoComplete="current-password"
                    value={data.password}
                    onChange={(e) => setData('password', e.target.value)}
                    error={errors.password}
                />
                <Button className="w-full" disabled={processing}>
                    {processing && <LoaderCircle className="animate-spin" />}
                    {t('auth.confirm')}
                </Button>
            </form>
        </AuthLayout>
    );
}
