import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { type ComponentProps, forwardRef, type ReactNode } from 'react';

interface FormFieldProps extends ComponentProps<typeof Input> {
    id: string;
    label: string;
    error?: string;
    /** Keep the label for screen readers only. */
    hideLabel?: boolean;
    /** Shown at the end of the label row (e.g. "Forgot password?"). */
    aside?: ReactNode;
}

/**
 * Label + input + error, linked for assistive technologies: the error is
 * announced with the field (aria-describedby) and marks it invalid.
 */
export const FormField = forwardRef<HTMLInputElement, FormFieldProps>(({ id, label, error, hideLabel, aside, className, ...props }, ref) => {
    const errorId = `${id}-error`;

    return (
        <div className="grid gap-2">
            <div className={cn('flex items-center gap-2', hideLabel && !aside && 'sr-only')}>
                <Label htmlFor={id} className={cn(hideLabel && 'sr-only')}>
                    {label}
                </Label>
                {aside && <div className="ms-auto text-sm">{aside}</div>}
            </div>
            <Input
                ref={ref}
                id={id}
                name={props.name ?? id}
                aria-invalid={error ? true : undefined}
                aria-describedby={error ? errorId : undefined}
                className={className}
                {...props}
            />
            <InputError id={errorId} message={error} />
        </div>
    );
});
FormField.displayName = 'FormField';
