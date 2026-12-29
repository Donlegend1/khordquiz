import Eyebrow from '@/Components/Site/Eyebrow';
import { SUPPORT_EMAIL } from '@/data/contact';
import groups from '@/data/site/faqs.json';
import { useTrans } from '@/lib/i18n';
import { Fragment, useState } from 'react';

// Copy supplied by KhordQuiz — keep wording as is. Each answer is a list of paragraphs; its
// strings are translation keys and :email is filled with SUPPORT_EMAIL.
export default function Faqs() {
    const t = useTrans();
    const [active, setActive] = useState(0);

    return (
        <section id="faqs" className="scroll-mt-[88px] bg-white">
            <div className="mx-auto grid max-w-7xl gap-10 px-6 py-16 lg:grid-cols-[320px_1fr] lg:gap-16 lg:px-[100px] lg:py-20">
                <div className="min-w-0 lg:sticky lg:top-[120px] lg:self-start">
                    <Eyebrow>{t('FAQs')}</Eyebrow>

                    <h2 className="mt-5 text-3xl font-bold leading-tight tracking-tight text-neutral-900 sm:text-4xl">
                        {t('Frequently Asked')}
                        <br />
                        <span className="font-display font-semibold tracking-normal text-brand">{t('Questions.')}</span>
                    </h2>

                    <div
                        role="tablist"
                        aria-label={t('FAQ topics')}
                        className="mt-8 flex gap-2 overflow-x-auto pb-1 lg:flex-col lg:overflow-visible"
                    >
                        {groups.map((item, index) => {
                            const selected = index === active;
                            return (
                                <button
                                    key={item.name}
                                    type="button"
                                    role="tab"
                                    aria-selected={selected}
                                    aria-controls={`faq-panel-${index}`}
                                    onClick={() => setActive(index)}
                                    className={`flex shrink-0 items-center justify-between gap-3 rounded-lg px-4 py-2.5 text-left text-sm font-medium transition lg:text-[15px] ${
                                        selected
                                            ? 'bg-neutral-900 text-white'
                                            : 'bg-gray-50 text-neutral-700 ring-1 ring-inset ring-gray-200 hover:bg-gray-100'
                                    }`}
                                >
                                    {t(item.name)}
                                    <span className={`text-xs ${selected ? 'text-white/60' : 'text-neutral-400'}`}>
                                        {item.items.length}
                                    </span>
                                </button>
                            );
                        })}
                    </div>

                    <p className="mt-8 hidden text-sm text-neutral-600 lg:block">
                        {t('Still have a question?')}
                        <br />
                        <a href={`mailto:${SUPPORT_EMAIL}`} className="font-medium text-brand hover:underline">
                            {SUPPORT_EMAIL}
                        </a>
                    </p>
                </div>

                {/* Every topic and answer stays in the page, hidden until opened, so search engines can read them. */}
                {groups.map((group, groupIndex) => (
                    <div
                        key={group.name}
                        id={`faq-panel-${groupIndex}`}
                        role="tabpanel"
                        aria-label={t(group.name)}
                        className={groupIndex === active ? 'flex min-w-0 flex-col gap-3' : 'hidden'}
                    >
                        {group.items.map((item, index) => (
                            <FaqItem key={item.question} {...item} defaultOpen={index === 0} />
                        ))}
                    </div>
                ))}
            </div>
        </section>
    );
}

function FaqItem({ question, answer, defaultOpen }) {
    const t = useTrans();
    const [open, setOpen] = useState(defaultOpen);

    return (
        <div className="rounded-lg border border-gray-200 bg-white transition hover:border-gray-300">
            <h3>
                <button
                    type="button"
                    onClick={() => setOpen((value) => !value)}
                    aria-expanded={open}
                    className="flex w-full items-center justify-between gap-4 px-5 py-4 text-left"
                >
                    <span className="text-[15px] font-medium text-neutral-900">{t(question)}</span>
                    <svg
                        className={`h-5 w-5 shrink-0 text-neutral-700 transition-transform ${open ? 'rotate-180' : ''}`}
                        viewBox="0 0 20 20"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2"
                        aria-hidden="true"
                    >
                        <path strokeLinecap="round" strokeLinejoin="round" d="M5 7.5l5 5 5-5" />
                    </svg>
                </button>
            </h3>

            <div className={open ? '-mt-1 space-y-2.5 px-5 pb-5 text-sm leading-relaxed text-neutral-700' : 'hidden'}>
                {answer.map((paragraph) => (
                    <p key={paragraph}>
                        <WithEmailLinks text={t(paragraph, { email: SUPPORT_EMAIL })} />
                    </p>
                ))}
            </div>
        </div>
    );
}

// Turns the support address and "Privacy Policy" (as translated) inside an answer into links.
function WithEmailLinks({ text }) {
    const t = useTrans();
    const inlineLinks = {
        [SUPPORT_EMAIL]: `mailto:${SUPPORT_EMAIL}`,
        [t('Privacy Policy')]: '/privacy-policy',
    };
    const escape = (value) => value.replace(/[.*+?^$()|[\]\\{}]/g, '\\$&');
    const pattern = new RegExp('(' + Object.keys(inlineLinks).map(escape).join('|') + ')');
    return text.split(pattern).map((part, index) =>
        inlineLinks[part] ? (
            <a key={index} href={inlineLinks[part]} className="font-medium text-brand hover:underline">
                {part}
            </a>
        ) : (
            <Fragment key={index}>{part}</Fragment>
        ),
    );
}
