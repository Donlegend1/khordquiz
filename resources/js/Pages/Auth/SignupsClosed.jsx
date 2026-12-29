import { Head, Link } from '@inertiajs/react';
import { useTrans } from '@/lib/i18n';

// Shown in place of the signup and register forms while an admin has
// switched sign-ups off in Admin → Site settings.
export default function SignupsClosed() {
    const t = useTrans();

    return (
        <div
            className="flex min-h-screen flex-col"
            style={{
                backgroundColor: '#FBF6F3',
                backgroundImage: [
                    'linear-gradient(to right, rgba(17, 24, 39, 0.05) 1px, transparent 1px)',
                    'linear-gradient(to bottom, rgba(17, 24, 39, 0.05) 1px, transparent 1px)',
                    'linear-gradient(to bottom, #F3F6FB 0%, #FBF4F0 55%, #FDEFE7 100%)',
                ].join(', '),
                backgroundSize: '48px 48px, 48px 48px, 100% 100%',
            }}
        >
            <Head title={t('Sign-ups are closed')} />

            <main className="flex flex-1 items-center justify-center px-6 py-16">
                <div className="w-full max-w-[520px] rounded-2xl border border-white bg-white/90 px-6 py-8 text-center shadow-[0_18px_50px_-24px_rgba(17,24,39,0.35)] sm:px-8">
                    <Link href="/" aria-label={t('KhordQuiz home')} className="mx-auto mb-2 block w-fit">
                        <img src="/images/logo-mark.png" alt="KhordQuiz" width="287" height="192" className="block h-14 w-auto" />
                    </Link>
                    <h1 className="mt-4 text-xl font-bold text-neutral-900">{t('Sign-ups are closed')}</h1>
                    <p className="mt-2 text-sm leading-relaxed text-neutral-600">
                        {t("We're not taking new members right now. Please check back soon.")}
                    </p>

                    <Link
                        href="/"
                        className="mt-6 inline-flex w-full items-center justify-center rounded-md bg-brand px-6 py-3 text-base font-medium text-white transition hover:bg-brand-dark"
                    >
                        {t('Back to home')}
                    </Link>

                    <p className="mt-5 text-sm text-neutral-600">
                        {t('Already have an account?')}{' '}
                        <Link href={route('login')} className="font-medium text-brand hover:underline">
                            {t('Sign in')}
                        </Link>
                    </p>
                </div>
            </main>
        </div>
    );
}
