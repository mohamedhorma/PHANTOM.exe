import { useAppearance } from '@/hooks/use-appearance';
import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import { Toaster, toast } from 'sonner';

/**
 * Shows the server's flash messages (`->with('success', ...)`) as toasts,
 * replacing the original hand-written toast context.
 */
export function FlashToaster() {
    const { flash, dir } = usePage<SharedData>().props;
    const { appearance } = useAppearance();

    useEffect(() => {
        if (flash.success) toast.success(flash.success);
        if (flash.error) toast.error(flash.error);
    }, [flash]);

    return <Toaster richColors closeButton dir={dir} position={dir === 'rtl' ? 'top-left' : 'top-right'} theme={appearance} />;
}
