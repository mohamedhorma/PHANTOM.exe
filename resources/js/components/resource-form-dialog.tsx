import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';
import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEvent, useEffect } from 'react';

type FieldValue = string | boolean;
export type FormValues = Record<string, FieldValue>;

interface BaseField {
    name: string;
    label: string;
    hint?: string;
    required?: boolean;
    /** Share the row with the next half field on wide screens (fields take the full row by default). */
    half?: boolean;
}

export type FieldConfig = BaseField &
    (
        | { type: 'text' | 'email' | 'password' | 'number' | 'date' | 'textarea'; placeholder?: string; autoComplete?: string }
        | { type: 'select'; options: { value: string; label: string }[] }
        | { type: 'checkbox' }
    );

interface ResourceFormDialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description?: string;
    fields: FieldConfig[];
    initialValues: FormValues;
    method: 'post' | 'put' | 'patch';
    url: string;
    submitText?: string;
}

/**
 * Create/edit form generated from a field list, carried over from the
 * original CrudModal. Validation runs on the server (Form Requests); its
 * errors appear under each field.
 */
export function ResourceFormDialog({
    open,
    onOpenChange,
    title,
    description,
    fields,
    initialValues,
    method,
    url,
    submitText,
}: ResourceFormDialogProps) {
    const { t } = useTrans();
    const form = useForm<FormValues>(initialValues);

    // Start from the given values each time the dialog opens.
    useEffect(() => {
        if (open) {
            form.setDefaults(initialValues);
            form.setData(initialValues);
            form.clearErrors();
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.submit(method, url, {
            preserveScroll: true,
            onSuccess: () => onOpenChange(false),
        });
    };

    const renderInput = (field: FieldConfig) => {
        const value = form.data[field.name];
        const invalid = Boolean(form.errors[field.name]);
        const common = { id: field.name, name: field.name, required: field.required, 'aria-invalid': invalid };

        switch (field.type) {
            case 'select':
                return (
                    <Select value={String(value ?? '')} onValueChange={(v) => form.setData(field.name, v)}>
                        <SelectTrigger id={field.name} aria-invalid={invalid}>
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {field.options.map((option) => (
                                <SelectItem key={option.value} value={option.value}>
                                    {option.label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                );
            case 'checkbox':
                return (
                    <Checkbox id={field.name} checked={value === true} onCheckedChange={(checked) => form.setData(field.name, checked === true)} />
                );
            case 'textarea':
                return (
                    <Textarea
                        {...common}
                        value={String(value ?? '')}
                        placeholder={field.placeholder}
                        onChange={(e) => form.setData(field.name, e.target.value)}
                    />
                );
            default:
                return (
                    <Input
                        {...common}
                        type={field.type}
                        value={String(value ?? '')}
                        placeholder={field.placeholder}
                        autoComplete={field.autoComplete}
                        onChange={(e) => form.setData(field.name, e.target.value)}
                    />
                );
        }
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-lg">
                <DialogTitle>{title}</DialogTitle>
                {description && <DialogDescription>{description}</DialogDescription>}

                <form onSubmit={submit} className="space-y-6" noValidate>
                    <div className="grid gap-4 sm:grid-cols-2">
                        {fields.map((field) => (
                            <div
                                key={field.name}
                                className={cn(
                                    'grid gap-2',
                                    !field.half && field.type !== 'checkbox' && 'sm:col-span-2',
                                    field.type === 'checkbox' && 'flex items-center gap-2 sm:col-span-2',
                                )}
                            >
                                {field.type === 'checkbox' && renderInput(field)}
                                <Label htmlFor={field.name} className={cn(field.type === 'checkbox' && 'font-normal')}>
                                    {field.label}
                                    {field.required && <span className="text-destructive"> *</span>}
                                </Label>
                                {field.type !== 'checkbox' && renderInput(field)}
                                {field.hint && <p className="text-muted-foreground text-xs">{field.hint}</p>}
                                <InputError message={form.errors[field.name]} />
                            </div>
                        ))}
                    </div>

                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button type="button" variant="outline" disabled={form.processing}>
                                {t('common.cancel')}
                            </Button>
                        </DialogClose>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing && <LoaderCircle className="animate-spin" />}
                            {submitText ?? t('common.save')}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
