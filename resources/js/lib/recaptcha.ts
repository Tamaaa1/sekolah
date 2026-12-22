declare global {
    interface Window {
        grecaptcha?: {
            ready: (cb: () => void) => void;
            execute: (siteKey: string, options: { action: string }) => Promise<string>;
        };
    }
}

const RECAPTCHA_SCRIPT_SELECTOR =
    'script[src*="google.com/recaptcha"], script[src*="gstatic.com/recaptcha"]';

/**
 * Muat skrip Google reCAPTCHA v3 secara dinamis jika belum tersedia di DOM.
 */
export function ensureRecaptchaLoaded(siteKey?: string): Promise<boolean> {
    if (!siteKey || typeof window === 'undefined' || typeof document === 'undefined') {
        return Promise.resolve(false);
    }

    if (window.grecaptcha) {
        return Promise.resolve(true);
    }

    const existing = document.querySelector<HTMLScriptElement>(RECAPTCHA_SCRIPT_SELECTOR);
    if (existing) {
        return new Promise((resolve) => {
            existing.addEventListener('load', () => resolve(Boolean(window.grecaptcha)), { once: true });
            existing.addEventListener('error', () => resolve(false), { once: true });
        });
    }

    return new Promise((resolve) => {
        const script = document.createElement('script');
        script.src = `https://www.google.com/recaptcha/api.js?render=${encodeURIComponent(siteKey)}`;
        script.async = true;
        script.defer = true;
        script.onload = () => resolve(Boolean(window.grecaptcha));
        script.onerror = () => resolve(false);
        document.head.appendChild(script);
    });
}

/**
 * Bersihkan badge dan skrip Google reCAPTCHA dari DOM (dipakai saat masuk area admin).
 */
export function cleanupRecaptcha(): void {
    if (typeof document === 'undefined') {
        return;
    }

    document.querySelectorAll('.grecaptcha-badge').forEach((badge) => {
        const parent = badge.parentElement;
        if (parent && parent.parentElement === document.body && parent.children.length === 1) {
            parent.remove();
        } else {
            badge.remove();
        }
    });

    document.querySelectorAll(RECAPTCHA_SCRIPT_SELECTOR).forEach((script) => {
        script.remove();
    });

    if (typeof window !== 'undefined') {
        delete window.grecaptcha;
    }
}

/**
 * Eksekusi Google reCAPTCHA v3 untuk mendapatkan token verifikasi interaksi
 *
 * @param action Nama aksi spesifik (misal: 'contact_submit', 'login', 'suggestion_submit')
 * @param siteKey Google reCAPTCHA v3 Site Key
 */
export async function executeRecaptcha(action: string, siteKey?: string): Promise<string | null> {
    if (!siteKey || typeof window === 'undefined') {
        return null;
    }

    if (!window.grecaptcha) {
        const loaded = await ensureRecaptchaLoaded(siteKey);
        if (!loaded || !window.grecaptcha) {
            return null;
        }
    }

    return new Promise((resolve) => {
        try {
            window.grecaptcha!.ready(async () => {
                try {
                    const token = await window.grecaptcha!.execute(siteKey, { action });
                    resolve(token);
                } catch (err) {
                    console.warn('[reCAPTCHA v3] Gagal mengeksekusi token:', err);
                    resolve(null);
                }
            });
        } catch (err) {
            console.warn('[reCAPTCHA v3] Ready error:', err);
            resolve(null);
        }
    });
}
