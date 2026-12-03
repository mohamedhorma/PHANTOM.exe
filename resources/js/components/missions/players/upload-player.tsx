import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTrans } from '@/hooks/use-trans';
import { type FormEvent, useState } from 'react';
import { type PlayerProps } from './types';

export function UploadPlayer({ mission, processing, errors, submit }: PlayerProps) {
    const { t } = useTrans();
    const [file, setFile] = useState<File | null>(null);
    const accept = mission.config?.accept?.join(',');
    const types = (mission.config?.types ?? []).join(', ');
    const sizeMb = Math.round(((mission.config?.max_kb ?? 0) / 1024) * 10) / 10;

    const onSubmit = (event: FormEvent) => {
        event.preventDefault();
        if (file) submit({ file });
    };

    return (
        <form onSubmit={onSubmit} className="space-y-4">
            <div className="grid gap-2">
                <Label htmlFor="file">{t('missions.upload_label')}</Label>
                <Input id="file" type="file" accept={accept} onChange={(event) => setFile(event.target.files?.[0] ?? null)} required />
                <p className="text-muted-foreground text-xs">{t('missions.upload_help', { types, size: sizeMb })}</p>
                <InputError message={errors.file} />
            </div>
            <Button type="submit" disabled={processing || !file}>
                {processing ? t('missions.submitting') : t('missions.submit')}
            </Button>
        </form>
    );
}
