import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { cleanupRecaptcha, ensureRecaptchaLoaded, executeRecaptcha } from '@/lib/recaptcha';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import {
    ArrowRightIcon,
    EnvelopeIcon,
    EyeIcon,
    EyeSlashIcon,
    LockClosedIcon,
} from '@heroicons/react/24/outline';

type Props = {
    status?: string;
    canResetPassword: boolean;
};

export default function Login({ status, canResetPassword }: Props) {
    const [showPassword, setShowPassword] = useState(false);
    const [email, setEmail] = useState('');
    const [password, setPassword] = useState('');
    const [remember, setRemember] = useState(false);
    const [processing, setProcessing] = useState(false);
    const page = usePage<{ recaptchaSiteKey?: string; errors?: Record<string, string> }>();
    const errors = page.props.errors || {};
    const siteKey = page.props.recaptchaSiteKey;

    useEffect(() => {
        return () => {
            cleanupRecaptcha();
        };
    }, []);

    const preloadRecaptcha = () => {
        void ensureRecaptchaLoaded(siteKey);
    };

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        if (processing) return;

        setProcessing(true);
        const siteKey = page.props.recaptchaSiteKey;
        const recaptchaToken = siteKey ? (await executeRecaptcha('login', siteKey)) || '' : '';

        router.post(
            store.url(),
            {
                email,
                password,
                remember,
                recaptcha_token: recaptchaToken,
            },
            {
                onSuccess: () => {
                    setPassword('');
                },
                onError: () => {
                    setPassword('');
                },
                onFinish: () => {
                    setProcessing(false);
                },
            }
        );
    };

    return (
        <>
            <Head title="Masuk ke Portal Sekolah - SMP Negeri 5 Sambas" />

            <form
                onSubmit={handleSubmit}
                onFocus={preloadRecaptcha}
                onPointerDown={preloadRecaptcha}
                className="flex flex-col gap-6"
            >
                <div className="space-y-5">
                    {/* Email Input Field with Icon & Underline Border */}
                    <div className="space-y-1.5">
                        <div className="group flex items-center gap-3 border-b-2 border-line-strong py-2 transition-colors focus-within:border-prussian">
                            <EnvelopeIcon className="h-5 w-5 text-ink-muted shrink-0 transition-colors group-focus-within:text-prussian" />
                            <input
                                id="email"
                                type="email"
                                name="email"
                                value={email}
                                onChange={(e) => setEmail(e.target.value)}
                                required
                                autoFocus
                                tabIndex={1}
                                autoComplete="email"
                                placeholder="Email"
                                className="w-full bg-transparent text-sm text-ink placeholder:text-ink-muted/70 focus:outline-hidden"
                            />
                        </div>
                        <InputError message={errors.email} />
                    </div>

                    {/* Password Input Field with Icon, Underline & Show Toggle */}
                    <div className="space-y-1.5">
                        <div className="group flex items-center gap-3 border-b-2 border-line-strong py-2 transition-colors focus-within:border-prussian">
                            <LockClosedIcon className="h-5 w-5 text-ink-muted shrink-0 transition-colors group-focus-within:text-prussian" />
                            <input
                                id="password"
                                type={showPassword ? 'text' : 'password'}
                                name="password"
                                value={password}
                                onChange={(e) => setPassword(e.target.value)}
                                required
                                tabIndex={2}
                                autoComplete="current-password"
                                placeholder="Kata Sandi"
                                className="w-full bg-transparent text-sm text-ink placeholder:text-ink-muted/70 focus:outline-hidden"
                            />
                            <button
                                type="button"
                                onClick={() => setShowPassword((prev) => !prev)}
                                className="text-ink-muted hover:text-prussian focus:outline-hidden cursor-pointer p-0.5 transition-colors"
                                tabIndex={-1}
                                aria-label={showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}
                            >
                                {showPassword ? (
                                    <EyeSlashIcon className="h-4 w-4" />
                                ) : (
                                    <EyeIcon className="h-4 w-4" />
                                )}
                            </button>
                        </div>
                        <InputError message={errors.password} />
                    </div>

                    {/* Remember Me & Forgot Password Row */}
                    <div className="flex items-center justify-between text-xs pt-0.5">
                        <div className="flex items-center space-x-2">
                            <Checkbox
                                id="remember"
                                name="remember"
                                checked={remember}
                                onCheckedChange={(checked) => setRemember(checked === true)}
                                tabIndex={3}
                                className="border-line-strong data-[state=checked]:bg-prussian data-[state=checked]:border-prussian"
                            />
                            <Label
                                htmlFor="remember"
                                className="text-xs text-ink-secondary cursor-pointer select-none font-normal"
                            >
                                Ingat saya
                            </Label>
                        </div>

                        {canResetPassword && (
                            <TextLink
                                href={request()}
                                className="text-xs font-medium text-prussian hover:text-prussian-hover hover:underline"
                                tabIndex={5}
                            >
                                Lupa kata sandi?
                            </TextLink>
                        )}
                    </div>

                    {/* Submit Button */}
                    <div className="pt-2">
                        <Button
                            type="submit"
                            disabled={processing}
                            tabIndex={4}
                            className="w-full h-11 rounded-full bg-prussian hover:bg-prussian-hover text-white font-semibold text-sm tracking-wider uppercase shadow-md shadow-prussian/20 transition-all flex items-center justify-center gap-2 cursor-pointer active:scale-[0.99] disabled:opacity-70 disabled:cursor-not-allowed"
                        >
                            {processing ? (
                                <>
                                    <Spinner className="h-4 w-4 text-white" />
                                    <span>Memproses...</span>
                                </>
                            ) : (
                                <>
                                    <span>Masuk ke Portal</span>
                                    <ArrowRightIcon className="h-4 w-4 stroke-[2.5]" />
                                </>
                            )}
                        </Button>
                    </div>

                    {/* Help & Support note */}
                    <LoginSupportLink />
                </div>
            </form>

            {status && (
                <div className="mt-4 p-3 rounded-xl bg-status-published-bg border border-status-published/30 text-center text-xs font-medium text-status-published">
                    {status}
                </div>
            )}
        </>
    );
}

Login.layout = {
    title: 'SMP Negeri 5 Sambas',
    description: 'Akses Portal Sekolah',
};

function LoginSupportLink() {
    const page = usePage<{ supportWhatsapp?: string }>();
    const rawWa = (page.props.supportWhatsapp || '').replace(/\D/g, '');
    const waDigits = rawWa.startsWith('0') ? '62' + rawWa.slice(1) : rawWa;

    return (
        <div className="text-center pt-2">
            <p className="text-[11px] text-ink-muted">
                Kendala akun portal?{' '}
                {waDigits ? (
                    <a
                        href={`https://wa.me/${waDigits}`}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="text-prussian hover:text-terracotta hover:underline font-medium transition-colors"
                    >
                        Hubungi Petugas IT
                    </a>
                ) : (
                    <Link
                        href="/kontak"
                        className="text-prussian hover:text-terracotta hover:underline font-medium transition-colors"
                    >
                        Hubungi Tata Usaha
                    </Link>
                )}
            </p>
        </div>
    );
}
