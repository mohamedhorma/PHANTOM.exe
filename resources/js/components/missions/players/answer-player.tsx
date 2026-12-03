import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTrans } from '@/hooks/use-trans';
import { Lightbulb } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import { type PlayerProps } from './types';

/** Puzzles and riddles: one typed answer. */
export function AnswerPlayer({ mission, processing, errors, submit }: PlayerProps) {
    const { t } = useTrans();
    const [answer, setAnswer] = useState('');
    const [hintVisible, setHintVisible] = useState(false);
    const hint = typeof mission.config?.hint === 'string' ? mission.config.hint : null;

    const onSubmit = (event: FormEvent) => {
        event.preventDefault();
        submit({ answer });
    };

    return (
        <form onSubmit={onSubmit} className="space-y-4">
            <div className="grid gap-2">
                <Label htmlFor="answer">{t('missions.answer_label')}</Label>
                <Input
                    id="answer"
                    value={answer}
                    onChange={(event) => setAnswer(event.target.value)}
                    placeholder={t('missions.answer_placeholder')}
                    autoComplete="off"
                    maxLength={500}
                    required
                />
                <InputError message={errors.answer} />
            </div>

            {hint &&
                (hintVisible ? (
                    <p className="bg-muted flex gap-2 rounded-lg p-3 text-sm">
                        <Lightbulb className="text-primary size-4 shrink-0" aria-hidden />
                        <span>
                            <span className="block font-medium">{t('missions.hint')}</span>
                            {hint}
                        </span>
                    </p>
                ) : (
                    <Button type="button" variant="link" className="h-auto px-0" onClick={() => setHintVisible(true)}>
                        <Lightbulb /> {t('missions.show_hint')}
                    </Button>
                ))}

            <div>
                <Button type="submit" disabled={processing || answer.trim() === ''}>
                    {processing ? t('missions.submitting') : t('missions.submit')}
                </Button>
            </div>
        </form>
    );
}
