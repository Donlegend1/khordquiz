import AppShell from '@/Layouts/AppShell';
import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { tk, useTrans } from '@/lib/i18n';

// Real challenges from the challenges table (ChallengeController), the same
// ones the mobile app lists. Quiz names come from the shared quiz catalog.
const META = tk(':quiz · :count questions');

function initials(name) {
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase())
        .join('');
}

function BoltIcon(props) {
    return (
        <svg viewBox="0 0 24 24" fill="currentColor" {...props}>
            <path d="M13 2L4 14h6l-1 8 9-12h-6l1-8z" />
        </svg>
    );
}

function ChallengeRow({ opponent, quiz, total, badge }) {
    const t = useTrans();
    const name = opponent || t('A friend');
    return (
        <li className="flex items-center gap-3 rounded-2xl border border-black/5 bg-white px-5 py-4">
            <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand/10 text-xs font-semibold text-brand">
                {initials(name)}
            </span>
            <div className="min-w-0 flex-1">
                <p className="font-medium text-neutral-900">{name}</p>
                <p className="mt-0.5 text-sm text-neutral-500">{t(META, { quiz, count: total })}</p>
            </div>
            {badge}
        </li>
    );
}

// A sent challenge nobody has played yet: the link can be sent again.
function CopyLinkButton({ url }) {
    const t = useTrans();
    const [copied, setCopied] = useState(false);

    async function copy() {
        try {
            await navigator.clipboard.writeText(url);
            setCopied(true);
            setTimeout(() => setCopied(false), 2000);
        } catch {
            window.prompt(t('Copy this challenge link'), url);
        }
    }

    return (
        <button
            type="button"
            onClick={copy}
            className="min-h-9 shrink-0 rounded-full bg-neutral-100 px-3 py-1.5 text-xs font-medium text-neutral-600 hover:bg-neutral-200"
        >
            <span aria-live="polite">{copied ? t('Copied!') : t('Copy link')}</span>
        </button>
    );
}

function ChallengeGroup({ title, items, badge }) {
    if (items.length === 0) return null;

    return (
        <section>
            <h2 className="text-lg font-semibold">{title}</h2>
            <ul className="mt-3 space-y-3">
                {items.map((item) => (
                    <ChallengeRow key={item.id} {...item} badge={badge(item)} />
                ))}
            </ul>
        </section>
    );
}

export default function Challenges({ yourTurn = [], pending = [], completed = [] }) {
    const t = useTrans();
    const hasAny = yourTurn.length > 0 || pending.length > 0 || completed.length > 0;

    return (
        <AppShell eyebrow={t('Member')} title={t('Challenges')} intro={t('Head-to-head quizzes with other students.')}>
            <Head title={t('Challenges')} />

            {!hasAny ? (
                <div className="flex flex-col items-center rounded-2xl border border-dashed border-neutral-300 bg-white px-5 py-12 text-center">
                    <span className="flex h-12 w-12 items-center justify-center rounded-full bg-neutral-100 text-neutral-400">
                        <BoltIcon className="h-5 w-5" />
                    </span>
                    <p className="mt-3 text-sm font-medium text-neutral-700">{t('No challenges yet')}</p>
                    <p className="mt-1 max-w-xs text-sm text-neutral-500">
                        {t("Finish a quiz and send it as a challenge to a friend — it'll show up here.")}
                    </p>
                </div>
            ) : (
                <div className="space-y-8">
                    <ChallengeGroup
                        title={t('Your turn')}
                        items={yourTurn}
                        badge={(item) => (
                            <Link
                                as="button"
                                method="post"
                                href={route('challenges.play', item.id)}
                                className="min-h-9 shrink-0 rounded-full bg-brand px-4 py-1.5 text-xs font-semibold text-white hover:bg-brand-dark focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand"
                            >
                                {t('Play now')}
                            </Link>
                        )}
                    />
                    <ChallengeGroup
                        title={t('Pending')}
                        items={pending}
                        badge={(item) => (item.share_url ? <CopyLinkButton url={item.share_url} /> : (
                            <span className="shrink-0 rounded-full bg-neutral-100 px-3 py-1 text-xs font-medium text-neutral-500">
                                {t('Waiting on them')}
                            </span>
                        ))}
                    />
                    <ChallengeGroup
                        title={t('Completed')}
                        items={completed}
                        badge={(item) => (
                            <span className={`shrink-0 text-sm font-medium ${item.status === 'won' ? 'text-emerald-600' : 'text-neutral-500'}`}>
                                {item.status === 'played'
                                    ? t(':count friends played', { count: item.players })
                                    : item.status === 'draw'
                                      ? t("It's a draw!")
                                      : t(item.status === 'won' ? 'You won :score' : 'You lost :score', { score: `${item.you}–${item.them}` })}
                            </span>
                        )}
                    />
                </div>
            )}
        </AppShell>
    );
}
