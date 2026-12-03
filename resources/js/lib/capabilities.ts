/**
 * What the device can comfortably do, to decide whether optional heavy
 * visuals (3D, Lottie, large animations) are worth loading.
 */
export type Requirement = 'webgl' | 'motion' | 'capable';

interface NavigatorHints extends Navigator {
    deviceMemory?: number;
    connection?: { saveData?: boolean; effectiveType?: string };
}

const hints = () => (typeof navigator === 'undefined' ? undefined : (navigator as NavigatorHints));

export function supportsWebGL(): boolean {
    try {
        const canvas = document.createElement('canvas');
        return !!(canvas.getContext('webgl2') ?? canvas.getContext('webgl'));
    } catch {
        return false;
    }
}

export const prefersReducedMotion = () => typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Data saver on, slow connection, little memory or few cores. */
export function isConstrained(): boolean {
    const nav = hints();
    if (!nav) return true;
    const connection = nav.connection;

    return (
        connection?.saveData === true ||
        ['slow-2g', '2g'].includes(connection?.effectiveType ?? '') ||
        (nav.deviceMemory !== undefined && nav.deviceMemory < 4) ||
        (nav.hardwareConcurrency !== undefined && nav.hardwareConcurrency <= 2)
    );
}

export function meets(requirements: Requirement[]): boolean {
    return requirements.every((requirement) => {
        switch (requirement) {
            case 'webgl':
                return supportsWebGL();
            case 'motion':
                return !prefersReducedMotion();
            case 'capable':
                return !isConstrained();
        }
    });
}
