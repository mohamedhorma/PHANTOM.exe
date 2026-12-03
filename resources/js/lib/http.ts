/**
 * JSON requests outside Inertia (the media picker). Laravel accepts the
 * XSRF-TOKEN cookie it sets as the CSRF token header.
 */
function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

export class HttpError extends Error {
    constructor(
        public status: number,
        public errors: Record<string, string[]> = {},
        message = `HTTP ${status}`,
    ) {
        super(message);
    }
}

export async function requestJson<T>(url: string, init: RequestInit = {}): Promise<T> {
    const response = await fetch(url, {
        credentials: 'same-origin',
        ...init,
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-XSRF-TOKEN': xsrfToken(), ...init.headers },
    });

    const body = response.headers.get('content-type')?.includes('json') ? await response.json() : null;
    if (!response.ok) {
        throw new HttpError(response.status, body?.errors ?? {}, body?.message);
    }

    return body as T;
}
