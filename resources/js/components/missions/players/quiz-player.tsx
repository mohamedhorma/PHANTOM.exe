import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';
import { CheckCircle2, XCircle } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import { type PlayerProps } from './types';

type Answers = Record<string, string | string[]>;

export function QuizPlayer({ mission, processing, errors, result, submit }: PlayerProps) {
    const { t } = useTrans();
    const questions = mission.config?.questions ?? [];
    const multiple = mission.config?.multiple ?? {};
    const corrections = (result?.feedback.questions ?? null) as Record<string, boolean> | null;
    const [answers, setAnswers] = useState<Answers>({});

    const toggle = (questionId: string, optionId: string) =>
        setAnswers((current) => {
            if (!multiple[questionId]) return { ...current, [questionId]: optionId };

            const chosen = new Set((current[questionId] as string[] | undefined) ?? []);
            if (chosen.has(optionId)) chosen.delete(optionId);
            else chosen.add(optionId);

            return { ...current, [questionId]: [...chosen] };
        });

    const isChosen = (questionId: string, optionId: string) => {
        const value = answers[questionId];

        return Array.isArray(value) ? value.includes(optionId) : value === optionId;
    };

    const complete = questions.every((question) => {
        const value = answers[question.id];

        return Array.isArray(value) ? value.length > 0 : !!value;
    });

    const onSubmit = (event: FormEvent) => {
        event.preventDefault();
        submit({ answers });
    };

    return (
        <form onSubmit={onSubmit} className="space-y-6">
            {mission.config?.pass_percent !== undefined && (
                <p className="text-muted-foreground text-sm">{t('missions.pass_mark', { percent: mission.config.pass_percent })}</p>
            )}

            <ol className="space-y-6">
                {questions.map((question, index) => {
                    const many = !!multiple[question.id];
                    const verdict = corrections?.[question.id];

                    return (
                        <li key={question.id}>
                            <fieldset className="space-y-3">
                                <legend className="mb-2 w-full">
                                    <span className="text-muted-foreground block text-xs font-medium">
                                        {t('missions.question', { current: index + 1, total: questions.length })}
                                    </span>
                                    <span className="flex items-start justify-between gap-2 font-medium">
                                        {question.prompt}
                                        {verdict !== undefined &&
                                            (verdict ? (
                                                <CheckCircle2 className="text-success size-5 shrink-0" aria-label={t('missions.correct')} />
                                            ) : (
                                                <XCircle className="text-destructive size-5 shrink-0" aria-label={t('missions.incorrect')} />
                                            ))}
                                    </span>
                                    <span className="text-muted-foreground text-xs">
                                        {many ? t('missions.choose_many') : t('missions.choose_one')}
                                    </span>
                                </legend>

                                <div className="grid gap-2 sm:grid-cols-2">
                                    {question.options.map((option) => (
                                        <label
                                            key={option.id}
                                            className={cn(
                                                'hover:bg-accent flex cursor-pointer items-center gap-3 rounded-lg border p-3 text-sm transition-colors',
                                                'has-[:focus-visible]:ring-ring has-[:focus-visible]:ring-2',
                                                isChosen(question.id, option.id) && 'border-primary bg-primary/5',
                                            )}
                                        >
                                            <input
                                                type={many ? 'checkbox' : 'radio'}
                                                name={`question-${question.id}`}
                                                value={option.id}
                                                checked={isChosen(question.id, option.id)}
                                                onChange={() => toggle(question.id, option.id)}
                                                className="accent-primary size-4"
                                            />
                                            {option.label}
                                        </label>
                                    ))}
                                </div>
                            </fieldset>
                        </li>
                    );
                })}
            </ol>

            <InputError message={errors.answers} />

            <Button type="submit" disabled={processing || !complete}>
                {processing ? t('missions.submitting') : t('missions.submit')}
            </Button>
        </form>
    );
}
