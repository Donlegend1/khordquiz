import PageHeader from '@/Components/Site/PageHeader';
import Seo from '@/Components/Site/Seo';
import categoryCopy from '@/data/site/categories.json';
import faqs from '@/data/site/faqs.json';
import SiteLayout from '@/Layouts/SiteLayout';
import { tk, useTrans } from '@/lib/i18n';
import { Link } from '@inertiajs/react';

// The page tells the same story as the FAQs, so it reuses their wording.
const answers = Object.fromEntries(faqs.flatMap((group) => group.items.map((item) => [item.question, item.answer])));

const sections = [
    { title: tk('Who KhordQuiz is for'), paragraphs: answers['Who is KhordQuiz for?'] },
    { title: tk('What you can train'), paragraphs: answers['What exactly can I train with KhordQuiz?'], link: { href: '/#categories', label: tk('Categories') } },
    { title: tk('How it works'), paragraphs: answers['How does KhordQuiz work?'], link: { href: '/#how-it-works', label: tk('How it works') } },
];

export default function About({ operator }) {
    const t = useTrans();

    return (
        <SiteLayout>
            <Seo title={t('About KhordQuiz')} />
            <PageHeader title={t('About KhordQuiz')}>{t(answers['What is KhordQuiz?'][0])}</PageHeader>

            <div className="mx-auto max-w-7xl px-6 pb-20 lg:px-[100px]">
                <div className="max-w-3xl space-y-10 text-base leading-relaxed text-neutral-700">
                    {sections.map((section) => (
                        <Section key={section.title} title={t(section.title)}>
                            {section.paragraphs.map((paragraph) => (
                                <p key={paragraph}>{t(paragraph)}</p>
                            ))}
                            {section.link && (
                                <a href={section.link.href} className="inline-block font-medium text-brand hover:underline">
                                    {t(section.link.label)}
                                </a>
                            )}
                        </Section>
                    ))}

                    <Section title={t('Learning paths')}>
                        <dl className="grid gap-4 sm:grid-cols-3">
                            {Object.entries(categoryCopy.paths).map(([level, intro]) => (
                                <div key={level} className="rounded-xl border border-gray-200 p-5">
                                    <dt className="font-semibold text-neutral-900">{t(level)}</dt>
                                    <dd className="mt-2 text-sm">{t(intro)}</dd>
                                </div>
                            ))}
                        </dl>
                    </Section>

                    <Section title={t('Who runs KhordQuiz')}>
                        <p>{t('KhordQuiz is operated by :company.', { company: operator })}</p>
                        <p className="flex flex-wrap gap-x-6 gap-y-2 font-medium text-brand">
                            <Link href="/contact" className="hover:underline">
                                {t('Contact KhordQuiz')}
                            </Link>
                            <a href="/#pricing" className="hover:underline">
                                {t('Pricing')}
                            </a>
                            <a href="/#faqs" className="hover:underline">
                                {t('FAQs')}
                            </a>
                        </p>
                    </Section>
                </div>
            </div>
        </SiteLayout>
    );
}

function Section({ title, children }) {
    return (
        <section>
            <h2 className="text-2xl font-bold tracking-tight text-neutral-900">{title}</h2>
            <div className="mt-4 space-y-4">{children}</div>
        </section>
    );
}
