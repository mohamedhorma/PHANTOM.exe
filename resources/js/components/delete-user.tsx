import { FormField } from '@/components/form-field';
import HeadingSmall from '@/components/heading-small';
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { useTrans } from '@/hooks/use-trans';
import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEventHandler, useRef } from 'react';

export default function DeleteUser() {
    const { t } = useTrans();
    const passwordInput = useRef<HTMLInputElement>(null);
    const { data, setData, delete: destroy, processing, reset, errors, clearErrors } = useForm({ password: '' });

    const closeModal = () => {
        clearErrors();
        reset();
    };

    const deleteUser: FormEventHandler = (e) => {
        e.preventDefault();
        destroy(route('profile.destroy'), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
            onError: () => passwordInput.current?.focus(),
            onFinish: () => reset(),
        });
    };

    return (
        <div className="space-y-6">
            <HeadingSmall title={t('account.delete_title')} description={t('account.delete_description')} />
            <div className="border-destructive/30 bg-destructive/5 space-y-4 rounded-lg border p-4">
                <div className="text-destructive space-y-0.5">
                    <p className="font-medium">{t('account.delete_warning')}</p>
                    <p className="text-sm">{t('account.delete_warning_text')}</p>
                </div>

                <Dialog>
                    <DialogTrigger asChild>
                        <Button variant="destructive">{t('account.delete_title')}</Button>
                    </DialogTrigger>
                    <DialogContent>
                        <DialogTitle>{t('account.delete_confirm_title')}</DialogTitle>
                        <DialogDescription>{t('account.delete_confirm_text')}</DialogDescription>
                        <form className="space-y-6" onSubmit={deleteUser}>
                            <FormField
                                ref={passwordInput}
                                id="delete-password"
                                name="password"
                                type="password"
                                label={t('auth.password')}
                                autoComplete="current-password"
                                value={data.password}
                                onChange={(e) => setData('password', e.target.value)}
                                error={errors.password}
                            />
                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button type="button" variant="secondary" onClick={closeModal}>
                                        {t('common.cancel')}
                                    </Button>
                                </DialogClose>
                                <Button type="submit" variant="destructive" disabled={processing}>
                                    {processing && <LoaderCircle className="animate-spin" />}
                                    {t('account.delete_title')}
                                </Button>
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>
            </div>
        </div>
    );
}
