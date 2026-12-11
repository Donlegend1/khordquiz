import AppShell from '@/Layouts/AppShell';
import QuizGuide, { hasQuizGuide } from '@/Components/Quiz/QuizGuide';
import { QuizVideoContext } from '@/Components/Quiz/QuizQuickGuide';
import { Head, Link } from '@inertiajs/react';
import { useTrans } from '@/lib/i18n';

// A category's illustrated guide as a page: every quiz's quick guide in catalog
// order, built from the same (translated) guide components as the quiz preview,
// so it follows the member's language.
export default function IllustratedGuide({ category, categorySlug, quizzes }) {
    const t = useTrans();
    const guided = quizzes.filter((quiz) => hasQuizGuide(quiz));

    return (
        <AppShell
            eyebrow={t('Illustrated guide')}
            title={t(category)}
            intro={t('Step-by-step guides for every quiz in this category.')}
            breadcrumbTitle={t('Illustrated guide')}
            action={
                <Link
                    href={route('quiz.category', { category: categorySlug })}
                    className="inline-flex min-h-11 items-center gap-2 rounded-xl border border-neutral-200 bg-white px-4 py-2.5 text-sm font-semibold text-neutral-700 transition-colors hover:border-neutral-400 hover:text-neutral-900"
                >
                    <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" strokeWidth="1.8" className="h-4 w-4">
                        <path d="M12.5 15l-5-5 5-5" strokeLinecap="round" strokeLinejoin="round" />
                    </svg>
                    {t('Choose a quiz')}
                </Link>
            }
        >
            <Head title={`${t('Illustrated guide')} · ${t(category)}`} />

            <div className="grid gap-8 lg:grid-cols-[220px_minmax(0,1fr)]">
                <nav aria-label={t('Contents')} className="lg:sticky lg:top-6 lg:self-start">
                    <p className="text-[11px] font-bold uppercase tracking-[0.16em] text-neutral-400">{t('Contents')}</p>
                    <ol className="mt-3 space-y-1">
                        {guided.map((quiz, index) => (
                            <li key={quiz.slug}>
                                <a
                                    href={`#${quiz.slug}`}
                                    className="flex gap-2 rounded-lg px-2 py-1.5 text-sm text-neutral-600 transition-colors hover:bg-white hover:text-neutral-900"
                                >
                                    <span className="w-5 shrink-0 text-right tabular-nums text-neutral-400">{index + 1}</span>
                                    {t(quiz.title)}
                                </a>
                            </li>
                        ))}
                    </ol>
                </nav>

                <div className="min-w-0 space-y-10">
                    {guided.map((quiz) => (
                        <section key={quiz.slug} id={quiz.slug} aria-labelledby={`${quiz.slug}-title`} className="scroll-mt-20">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <h2 id={`${quiz.slug}-title`} className="text-2xl font-bold tracking-tight text-neutral-900">{t(quiz.title)}</h2>
                                <Link
                                    href={route('quiz.category', { category: categorySlug, quiz: quiz.slug })}
                                    className="rounded-xl bg-brand px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-dark"
                                >
                                    {t('Start Quiz')}
                                </Link>
                            </div>
                            <QuizVideoContext.Provider value={quiz.video_embed}>
                                <QuizGuide quiz={quiz} />
                            </QuizVideoContext.Provider>
                        </section>
                    ))}
                </div>
            </div>
        </AppShell>
    );
}
