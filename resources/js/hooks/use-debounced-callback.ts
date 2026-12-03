import { useEffect, useMemo, useRef } from 'react';

/** A stable function that runs `callback` once calls stop for `delay` ms. */
export function useDebouncedCallback<A extends unknown[]>(callback: (...args: A) => void, delay = 300) {
    const latest = useRef(callback);
    const timer = useRef<ReturnType<typeof setTimeout>>(undefined);

    useEffect(() => {
        latest.current = callback;
    }, [callback]);

    useEffect(() => () => clearTimeout(timer.current), []);

    return useMemo(
        () =>
            (...args: A) => {
                clearTimeout(timer.current);
                timer.current = setTimeout(() => latest.current(...args), delay);
            },
        [delay],
    );
}
