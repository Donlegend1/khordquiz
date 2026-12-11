import AppShell from '@/Layouts/AppShell';
import { Head, router, useForm } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import { tk, useTrans } from '@/lib/i18n';

// Members' real suggestions, the same board the mobile app shows. Titles and
// descriptions are shown exactly as their authors wrote them.
const TABS = [
    { label: tk('Pending'), value: 'pending' },
    { label: tk('Approved'), value: 'approved' },
    { label: tk('Declined'), value: 'declined' },
    { label: tk('Done'), value: 'done' },
];
const BADGES = {
    pending: 'bg-amber-50 text-amber-800 border-amber-200',
    approved: 'bg-sky-50 text-sky-700 border-sky-200',
    declined: 'bg-neutral-100 text-neutral-600 border-neutral-200',
    done: 'bg-emerald-50 text-emerald-700 border-emerald-200',
};
const BADGE_LABEL = { pending: tk('Pending Review'), approved: tk('Approved'), declined: tk('Declined'), done: tk('Done') };
const EMPTY = {
    pending: tk('No ideas waiting for review. Be the first to submit one!'),
    approved: tk('No approved ideas yet.'),
    declined: tk('No declined ideas.'),
    done: tk('Nothing shipped yet — stay tuned.'),
};

function PlusIcon(props) {
    return (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" {...props}>
            <path d="M12 5v14M5 12h14" />
        </svg>
    );
}

function VoteIcon(props) {
    return (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <circle cx="12" cy="12" r="9" />
            <path d="M12 16V8M8.5 11.5L12 8l3.5 3.5" />
        </svg>
    );
}

export default function Suggestions({ suggestions: initialSuggestions }) {
    const t = useTrans();
    const [suggestions, setSuggestions] = useState(initialSuggestions);
    const [tab, setTab] = useState('pending');
    const [composing, setComposing] = useState(false);
    const form = useForm({ title: '', description: '' });

    useEffect(() => setSuggestions(initialSuggestions), [initialSuggestions]);

    const visible = useMemo(() => {
        const items = suggestions.filter((item) => item.status === tab);
        return tab === 'pending' ? [...items].sort((a, b) => b.votes - a.votes) : items;
    }, [suggestions, tab]);

    const ready = form.data.title.trim().length > 0 && form.data.description.trim().length > 0;

    function submitIdea() {
        if (!ready || form.processing) return;
        form.transform((data) => ({ title: data.title.trim(), description: data.description.trim() }));
        form.post(route('suggestions.store'), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setComposing(false);
                setTab('pending');
            },
        });
    }

    // Updated on screen straight away; the server request just persists it.
    function toggleVote(id) {
        setSuggestions((current) =>
            current.map((item) => (item.id === id ? { ...item, voted: !item.voted, votes: item.votes + (item.voted ? -1 : 1) } : item)),
        );
        router.post(route('suggestions.vote', id), {}, { preserveScroll: true, preserveState: true });
    }

    return (
        <AppShell eyebrow={t('Member')} title={t('Suggestions')} intro={t('Vote and submit ideas.')}>
            <Head title={t('Suggestions')} />

            <button
                type="button"
                onClick={() => setComposing((value) => !value)}
                className="mb-4 flex w-full items-center justify-center gap-2 rounded-xl border border-brand px-4 py-3 text-sm font-semibold text-brand transition-colors duration-150 hover:bg-brand/5"
            >
                {composing ? (
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" className="h-4 w-4">
                        <path d="M6 6l12 12M18 6L6 18" />
                    </svg>
                ) : (
                    <PlusIcon className="h-4 w-4" />
                )}
                {composing ? t('Cancel') : t('Submit a Feature Idea')}
            </button>

            {composing && (
                <div className="mb-5 space-y-3 rounded-xl border border-black/5 bg-neutral-50 p-4">
                    <p className="text-sm font-bold text-neutral-900">{t('New Suggestion')}</p>
                    <div className="border-t border-black/10" />
                    <div className="space-y-1.5">
                        <label className="text-sm text-neutral-700">{t('Title')}</label>
                        <input
                            type="text"
                            value={form.data.title}
                            maxLength={120}
                            onChange={(e) => form.setData('title', e.target.value)}
                            placeholder={t('Title (e.g. Ear Training Mode)')}
                            className="w-full rounded-lg border border-neutral-200 px-3 py-2.5 text-sm text-neutral-900 placeholder:text-neutral-400 focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
                        />
                    </div>
                    <div className="space-y-1.5">
                        <label className="text-sm text-neutral-700">{t('Describe Your Idea')}</label>
                        <textarea
                            value={form.data.description}
                            maxLength={1000}
                            onChange={(e) => form.setData('description', e.target.value)}
                            placeholder={t('Describe your idea here...')}
                            rows={4}
                            className="w-full resize-none rounded-lg border border-neutral-200 px-3 py-2.5 text-sm text-neutral-900 placeholder:text-neutral-400 focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
                        />
                    </div>
                    {(form.errors.title || form.errors.description) && (
                        <p className="text-sm text-rose-700">{form.errors.title ?? form.errors.description}</p>
                    )}
                    <button
                        type="button"
                        disabled={!ready || form.processing}
                        onClick={submitIdea}
                        className="w-full rounded-lg bg-brand py-3 text-sm font-semibold text-white transition-opacity duration-150 disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        {t('Submit Idea')}
                    </button>
                </div>
            )}

            <div className="mb-5 inline-flex w-full rounded-xl border border-neutral-200 bg-neutral-100 p-1">
                {TABS.map((item) => (
                    <button
                        key={item.value}
                        type="button"
                        onClick={() => setTab(item.value)}
                        className={`flex-1 rounded-lg py-2 text-sm font-semibold transition-colors duration-150 ${
                            tab === item.value ? 'bg-brand text-white shadow-sm' : 'text-neutral-600 hover:text-neutral-900'
                        }`}
                    >
                        {t(item.label)}
                    </button>
                ))}
            </div>

            {visible.length === 0 ? (
                <p className="py-10 text-center text-sm text-neutral-500">{t(EMPTY[tab])}</p>
            ) : (
                <div className="space-y-3">
                    {visible.map((item) => {
                        const voted = item.voted;
                        const canVote = item.status === 'pending';
                        return (
                            <div key={item.id} className="rounded-2xl border border-black/5 bg-white p-4">
                                <span className={`inline-block rounded-full border px-2.5 py-0.5 text-xs font-semibold ${BADGES[item.status]}`}>
                                    {t(BADGE_LABEL[item.status])}
                                </span>
                                <p className="mt-2.5 text-[15px] font-bold text-neutral-900">{item.title}</p>
                                <p className="mt-1 text-sm leading-relaxed text-neutral-500">{item.description}</p>
                                {item.reason && (
                                    <p className="mt-2 text-sm leading-relaxed text-orange-800">{t('Reason: :reason', { reason: item.reason })}</p>
                                )}
                                <div className="mt-3 flex items-center justify-between border-t border-black/5 pt-3">
                                    <span className="text-sm text-neutral-600">{t('By :author', { author: item.author })}</span>
                                    <button
                                        type="button"
                                        disabled={!canVote}
                                        onClick={() => toggleVote(item.id)}
                                        className={`flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold transition-colors duration-150 ${
                                            voted ? 'bg-rose-50 text-brand' : 'bg-neutral-100 text-neutral-600'
                                        } ${canVote ? 'hover:opacity-80' : 'cursor-default opacity-70'}`}
                                    >
                                        {canVote && <VoteIcon className="h-3.5 w-3.5" />}
                                        {t(':count Votes', { count: item.votes })}
                                    </button>
                                </div>
                            </div>
                        );
                    })}
                </div>
            )}
        </AppShell>
    );
}
