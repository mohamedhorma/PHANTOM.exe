import { type MissionResult } from '@/types';
import { type Mission } from '@/types/engine';

export type SubmitData = Record<string, string | string[] | Record<string, string | string[]> | File | number | null>;

export interface PlayerProps {
    mission: Mission;
    processing: boolean;
    /** Validation errors for this mission's fields (answers, answer, file...). */
    errors: Record<string, string>;
    /** The last result, e.g. to show quiz corrections. */
    result: MissionResult | null;
    submit: (data: SubmitData) => void;
}
