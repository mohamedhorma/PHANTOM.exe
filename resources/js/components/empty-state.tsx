import { cn } from '@/lib/utils';
import { type LucideIcon } from 'lucide-react';
import { type ReactNode } from 'react';

interface EmptyStateProps {
    icon: LucideIcon;
    title: string;
    description?: string;
    action?: ReactNode;
    className?: string;
}

export function EmptyState({ icon: Icon, title, description, action, className }: EmptyStateProps) {
    return (
        <div className={cn('flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed px-6 py-12 text-center', className)}>
            <div className="bg-muted text-muted-foreground flex size-12 items-center justify-center rounded-full">
                <Icon className="size-6" aria-hidden />
            </div>
            <div className="space-y-1">
                <p className="font-medium">{title}</p>
                {description && <p className="text-muted-foreground text-sm">{description}</p>}
            </div>
            {action}
        </div>
    );
}
