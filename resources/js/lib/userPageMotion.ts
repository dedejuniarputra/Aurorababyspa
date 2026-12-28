import gsap from 'gsap';

export type SlideDirection = 'forward' | 'back' | 'fade';

const MENU_TAB_ORDER: Record<string, number> = {
    '/dashboard': 0,
    '/user/layanan': 1,
    '/user/riwayat': 2,
    '/user/profile': 3,
};

let lastPath: string | null = null;
let queuedDirection: SlideDirection | null = null;
let popstateBound = false;

function normalizePath(url: string): string {
    return url.split('?')[0].split('#')[0] || '/';
}

function ensurePopstateListener(): void {
    if (popstateBound || typeof window === 'undefined') return;
    popstateBound = true;
    window.addEventListener('popstate', () => {
        queuedDirection = 'back';
    });
}

export function prefersReducedMotion(): boolean {
    return typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

/**
 * Marks the next Inertia page mount as a back navigation so it enters with a clean left slide.
 */
export function markBackNavigation(): void {
    queuedDirection = 'back';
}

export function resolveEnterDirection(currentUrl: string): SlideDirection {
    ensurePopstateListener();

    const currentPath = normalizePath(currentUrl);
    const previousPath = lastPath;
    lastPath = currentPath;

    if (queuedDirection) {
        const direction = queuedDirection;
        queuedDirection = null;
        return direction;
    }

    if (!previousPath || previousPath === currentPath) {
        return 'fade';
    }

    const prevIndex = MENU_TAB_ORDER[previousPath];
    const currIndex = MENU_TAB_ORDER[currentPath];

    // Returning from a nested sub-page (e.g. Booking) to any menu tab slides back from left.
    if (prevIndex === undefined && currIndex !== undefined) {
        return 'back';
    }

    // Entering a sub-page from a menu tab slides forward from right.
    if (prevIndex !== undefined && currIndex === undefined) {
        return 'forward';
    }

    if (prevIndex !== undefined && currIndex !== undefined) {
        return currIndex < prevIndex ? 'back' : 'forward';
    }

    return 'fade';
}

/**
 * Smooth directional GSAP slide helper for page mounts, step switches, and back transitions.
 */
export function animateSlide(target: HTMLElement | null, direction: SlideDirection): gsap.core.Tween | null {
    if (!target || prefersReducedMotion()) return null;

    gsap.killTweensOf(target);

    if (direction === 'back') {
        return gsap.fromTo(
            target,
            { x: -26, opacity: 0 },
            { x: 0, opacity: 1, duration: 0.34, ease: 'power3.out', clearProps: 'transform,opacity' },
        );
    }

    if (direction === 'forward') {
        return gsap.fromTo(
            target,
            { x: 26, opacity: 0 },
            { x: 0, opacity: 1, duration: 0.34, ease: 'power3.out', clearProps: 'transform,opacity' },
        );
    }

    return gsap.fromTo(
        target,
        { y: 12, opacity: 0 },
        { y: 0, opacity: 1, duration: 0.36, ease: 'power2.out', clearProps: 'transform,opacity' },
    );
}

/**
 * Runs page entrance motion inside UserLayout: full-page directional slide plus subtle stagger on forward/menu visits.
 */
export function animateUserPageEnter(mainEl: HTMLElement | null, currentUrl: string): gsap.Context | null {
    if (!mainEl || prefersReducedMotion()) return null;

    const direction = resolveEnterDirection(currentUrl);

    return gsap.context(() => {
        animateSlide(mainEl, direction);

        // On back navigation, keep the transition as a clean, fast slide without extra item stagger.
        if (direction === 'back') return;

        const items = mainEl.querySelectorAll<HTMLElement>(
            '[data-user-gsap], [data-gsap="layanan-filter"], [data-gsap="layanan-card"]',
        );

        if (items.length > 0) {
            gsap.fromTo(
                items,
                { y: 12, opacity: 0 },
                {
                    y: 0,
                    opacity: 1,
                    duration: 0.36,
                    stagger: 0.045,
                    delay: 0.05,
                    ease: 'power2.out',
                    clearProps: 'transform,opacity',
                },
            );
        }
    }, mainEl);
}

/**
 * Softly animates in-page tab or filter updates without a full slide.
 */
export function animateSoftReveal(
    targets: HTMLElement | HTMLElement[] | NodeListOf<Element> | null,
): gsap.core.Tween | null {
    if (!targets || prefersReducedMotion()) return null;
    const count = targets instanceof HTMLElement ? 1 : targets.length;
    if (count === 0) return null;

    gsap.killTweensOf(targets);
    return gsap.fromTo(
        targets,
        { y: 8, opacity: 0 },
        {
            y: 0,
            opacity: 1,
            duration: 0.28,
            stagger: count > 1 ? 0.035 : 0,
            ease: 'power2.out',
            clearProps: 'transform,opacity',
        },
    );
}

