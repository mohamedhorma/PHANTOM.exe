import { meets, type Requirement } from '@/lib/capabilities';
import { Component, type ComponentType, type ReactNode, useEffect, useState } from 'react';

interface OptionalVisualProps<P extends object> {
    /**
     * Dynamic import of the heavy component, e.g. `() => import('./scenes/globe')`.
     * Its code (and libraries such as three.js) is only downloaded when shown,
     * so the basic experience never depends on it.
     */
    load: () => Promise<{ default: ComponentType<P> }>;
    props: P;
    /** The lightweight 2D version: shown first, and kept when the device is not suitable or loading fails. */
    fallback: ReactNode;
    requires?: Requirement[];
}

/**
 * Optional visual enhancement (3D scene, Lottie animation, rich SVG…) with
 * a 2D fallback. Nothing in the engine needs it; theme-specific pages can
 * use it without making the heavy library part of the main bundle.
 */
export function OptionalVisual<P extends object>({ load, props, fallback, requires = ['webgl', 'motion', 'capable'] }: OptionalVisualProps<P>) {
    const [Loaded, setLoaded] = useState<ComponentType<P> | null>(null);
    const requirementKey = requires.join(',');

    useEffect(() => {
        let cancelled = false;
        if (!meets(requirementKey.split(',') as Requirement[])) return;

        load()
            .then((module) => !cancelled && setLoaded(() => module.default))
            .catch(() => undefined); // offline or failed chunk: keep the fallback

        return () => {
            cancelled = true;
        };
        // `load` is usually an inline arrow; loading once per mount is intended.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [requirementKey]);

    if (!Loaded) return <>{fallback}</>;

    return (
        <FallbackBoundary fallback={fallback}>
            <Loaded {...props} />
        </FallbackBoundary>
    );
}

/** A crash inside the enhancement (e.g. lost WebGL context) shows the fallback instead of breaking the page. */
class FallbackBoundary extends Component<{ fallback: ReactNode; children: ReactNode }, { failed: boolean }> {
    state = { failed: false };

    static getDerivedStateFromError() {
        return { failed: true };
    }

    render() {
        return this.state.failed ? this.props.fallback : this.props.children;
    }
}
