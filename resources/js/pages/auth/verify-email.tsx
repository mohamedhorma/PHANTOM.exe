import { StatusMessage } from '@/components/status-message';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { useTrans } from '@/hooks/use-trans';
import AuthLayout from '@/layouts/auth-layout';
import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEventHandler } from 'react';

export default function VerifyEmail({ status }: { status?: string }) {
    const { t } = useTrans();
    const { post, processing } = useForm({});

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('verification.send'));
    };

    return (
        <AuthLayout title={t('auth.verify_title')} description={t('auth.verify_description')}>
            {status === 'verification-link-sent' && <StatusMessage>{t('auth.verify_sent')}</StatusMessage>}

            <form onSubmit={submit} className="flex flex-col items-center gap-6">
                <Button disabled={processing} variant="secondary">
                    {processing && <LoaderCircle className="animate-spin" />}
                    {t('auth.verify_resend')}
                </Button>
                <TextLink href={route('logout')} method="post" as="button" className="text-sm">
                    {t('auth.logout')}
                </TextLink>
            </form>
        </AuthLayout>
    );
}
