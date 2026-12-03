import { cn } from '@/lib/utils';
import { CheckCircle2 } from 'lucide-react';

/** A short success message (e.g. "link sent"), announced politely. */
export function StatusMessage({ children, className }: { children?: React.ReactNode; className?: string }) {
    if (!children) return null;

    return (
        <p role="status" className={cn('bg-success/10 text-success flex items-start gap-2 rounded-md px-3 py-2 text-sm font-medium', className)}>
            <CheckCircle2 className="mt-0.5 size-4 shrink-0" aria-hidden />
            <span>{children}</span>
        </p>
    );
}
