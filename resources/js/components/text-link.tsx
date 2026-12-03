import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';
import { ComponentProps } from 'react';

type LinkProps = ComponentProps<typeof Link>;

export default function TextLink({ className = '', children, ...props }: LinkProps) {
    return (
        <Link
            className={cn(
                'text-foreground decoration-muted-foreground/50 rounded-sm underline underline-offset-4 transition-colors hover:decoration-current',
                className,
            )}
            {...props}
        >
            {children}
        </Link>
    );
}
