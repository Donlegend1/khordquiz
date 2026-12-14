import { activeMistakes, mistakeStorageKey, readClearedMistakes } from '@/lib/sampleMistakes';
import AppShell from '@/Layouts/AppShell';
import { Head, Link, router, usePage } from '@inertiajs/react';
import NotificationBadge, { relativeTime } from '@/Components/NotificationBadge';
import { useEffect, useRef, useState } from 'react';
import { scoreTone } from '@/lib/scoreColor';
import { tk, useTrans } from '@/lib/i18n';

const iconProps = {
    viewBox: '0 0 24 24',
    fill: 'none',
    stroke: 'currentColor',
    strokeWidth: 1.8,
    strokeLinecap: 'round',
    strokeLinejoin: 'round',
    'aria-hidden': true,
};

function FlameIcon(props) {
    return (
        <svg {...iconProps} {...props}>
            <path d="M12 2.5c1 3 .5 4.5-1 6-2 2-3 3.8-3 6a4 4 0 008 0c0-1.3-.5-2-1-2.8.9.4 2 1.6 2 3.8a5 5 0 01-10 0c0-4.2 3-6 4-8.2.6-1.3.7-2.8 1-4.8z" />
        </svg>
    );
}

function TargetIcon(props) {
    return (
        <svg {...iconProps} {...props}>
            <circle cx="12" cy="12" r="8.5" />
            <circle cx="12" cy="12" r="4.5" />
            <circle cx="12" cy="12" r="0.8" fill="currentColor" stroke="none" />
        </svg>
    );
}

function BookIcon(props) {
    return (
        <svg {...iconProps} {...props}>
            <path d="M4 5.5A2.5 2.5 0 016.5 3H12v18H6.5A2.5 2.5 0 014 18.5v-13z" />
            <path d="M20 5.5A2.5 2.5 0 0017.5 3H12v18h5.5a2.5 2.5 0 002.5-2.5v-13z" />
        </svg>
    );
}

function BellIcon(props) {
    return (
        <svg {...iconProps} {...props}>
            <path d="M6 9a6 6 0 1112 0c0 4.2 1.3 5.6 1.5 6H4.5c.2-.4 1.5-1.8 1.5-6z" />
            <path d="M10.3 19a1.8 1.8 0 003.4 0" />
        </svg>
    );
}

function PlayIcon(props) {
    return (
        <svg {...iconProps} fill="currentColor" stroke="none" {...props}>
            <path d="M8 5.5v13l11-6.5-11-6.5z" />
        </svg>
    );
}

function ChevronIcon(props) {
    return (
        <svg {...iconProps} {...props}>
            <path d="M9 5l7 7-7 7" />
        </svg>
    );
}

function LightbulbIcon(props) {
    return (
        <svg {...iconProps} {...props}>
            <path d="M9 18h6M10 21h4M8 11a4 4 0 118 0c0 1.8-1 2.6-2 3.5-.6.6-1 1.1-1 1.5h-2c0-.4-.4-.9-1-1.5-1-.9-2-1.7-2-3.5z" />
        </svg>
    );
}

function RefreshIcon(props) {
    return (
        <svg {...iconProps} {...props}>
            <path d="M4 12a8 8 0 0113.7-5.7L20 8M20 4v4h-4" />
            <path d="M20 12a8 8 0 01-13.7 5.7L4 16M4 20v-4h4" />
        </svg>
    );
}

function BookmarkIcon(props) {
    return (
        <svg {...iconProps} {...props}>
            <path d="M6 3.5h12v17l-6-4-6 4v-17z" />
        </svg>
    );
}

function BoltIcon(props) {
    return (
        <svg {...iconProps} fill="currentColor" stroke="none" {...props}>
            <path d="M13 2L4 14h6l-1 8 9-12h-6l1-8z" />
        </svg>
    );
}

function FootstepsIcon(props) {
    return (
        <svg {...iconProps} {...props}>
            <ellipse cx="8" cy="7" rx="2.3" ry="3.2" transform="rotate(-18 8 7)" />
            <path d="M6 12c-.5 2 .5 3.5 2 3.5s2-1 1.6-2.8" />
            <ellipse cx="16" cy="13" rx="2.3" ry="3.2" transform="rotate(18 16 13)" />
            <path d="M18 18c.5 2-.5 3.5-2 3.5s-2-1-1.6-2.8" />
        </svg>
    );
}

function EarIcon(props) {
    return (
        <svg {...iconProps} {...props}>
            <path d="M13 3a6 6 0 00-6 6c0 2 1 2.8 1 4.5A2.5 2.5 0 0010.5 16" />
            <path d="M13 3a6 6 0 016 6c0 4-3 4-3 8a3 3 0 01-6 0" />
            <path d="M10 9a2 2 0 012 2c0 1.2-1 1.3-1 2.5" />
        </svg>
    );
}

function MusicalNotesIcon(props) {
    return (
        <svg {...iconProps} {...props}>
            <path d="M9 17V6l10-2v9" />
            <circle cx="7" cy="17" r="2.5" />
            <circle cx="17" cy="13" r="2.5" />
        </svg>
    );
}

function CalendarIcon(props) {
    return (
        <svg {...iconProps} {...props}>
            <rect x="3.5" y="5" width="17" height="15.5" rx="2" />
            <path d="M3.5 9.5h17M8 3v4M16 3v4" />
        </svg>
    );
}

function TrophyIcon(props) {
    return (
        <svg {...iconProps} {...props}>
            <path d="M8 4h8v5a4 4 0 01-8 0V4z" />
            <path d="M8 5H5a3 3 0 003 3M16 5h3a3 3 0 01-3 3" />
            <path d="M12 13v3M9 20h6M10 20v-2.5h4V20" />
        </svg>
    );
}

function RibbonIcon(props) {
    return (
        <svg {...iconProps} fill="currentColor" stroke="none" {...props}>
            <path d="M12 2.5a5 5 0 100 10 5 5 0 000-10zm0 2a3 3 0 110 6 3 3 0 010-6z" />
            <path d="M9 11l-3 9 6-2.5L18 20l-3-9-1.2.8a5 5 0 01-3.6 0z" />
        </svg>
    );
}

function LockIcon(props) {
    return (
        <svg {...iconProps} {...props}>
            <rect x="5" y="10.5" width="14" height="9" rx="2" />
            <path d="M8 10.5V7a4 4 0 118 0v3.5" />
        </svg>
    );
}

function QuizNoteIcon(props) {
    return (
        <svg {...iconProps} {...props}>
            <circle cx="12" cy="12" r="8.5" />
            <path d="M10 9.3l5.5 2.7-5.5 2.7z" fill="currentColor" stroke="none" />
        </svg>
    );
}

const ACHIEVEMENT_ICONS = {
    footsteps: FootstepsIcon,
    ear: EarIcon,
    'musical-notes': MusicalNotesIcon,
    flame: FlameIcon,
    calendar: CalendarIcon,
    trophy: TrophyIcon,
};
const ACHIEVEMENTS_PREVIEW = 3;

function Achievements({ achievements }) {
    const t = useTrans();
    const [showAll, setShowAll] = useState(false);
    const unlocked = achievements.filter((a) => a.current >= a.target);
    // Closest to unlocking first, then the ones already earned — same order as the app.
    const ordered = [
        ...achievements.filter((a) => a.current < a.target).sort((a, b) => b.current / b.target - a.current / a.target),
        ...unlocked,
    ];
    const visible = showAll ? ordered : ordered.slice(0, ACHIEVEMENTS_PREVIEW);

    return (
        <section className="lg:col-span-2">
            <div className="flex items-baseline justify-between">
                <h2 className="text-lg font-semibold">
                    {t('Achievements')} <span className="ml-1 text-sm font-normal text-neutral-400">{unlocked.length}/{achievements.length}</span>
                </h2>
                <button type="button" onClick={() => setShowAll((v) => !v)} className="text-sm font-semibold text-brand hover:text-brand-dark">
                    {showAll ? t('Show less') : t('See all')}
                </button>
            </div>

            <div className="mt-4 space-y-3">
                {visible.map((achievement) => {
                    const earned = achievement.current >= achievement.target;
                    const progress = Math.min(achievement.current, achievement.target);
                    const Icon = ACHIEVEMENT_ICONS[achievement.icon] ?? TrophyIcon;

                    return (
                        <article key={achievement.name} className="flex items-center gap-3 rounded-2xl border border-black/5 bg-white px-4 py-3.5">
                            <span className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-full ${earned ? 'bg-amber-50 text-amber-600' : 'bg-neutral-100 text-neutral-400'}`}>
                                <Icon className="h-[18px] w-[18px]" />
                            </span>
                            <div className="min-w-0 flex-1">
                                <p className="font-bold text-neutral-800">{achievement.name}</p>
                                <p className="text-sm text-neutral-500">{achievement.detail}</p>
                                {!earned && achievement.target > 1 && (
                                    <div className="mt-1.5 flex items-center gap-2">
                                        <div className="h-1 flex-1 overflow-hidden rounded-full bg-neutral-100">
                                            <div className="h-full rounded-full bg-neutral-400" style={{ width: `${(progress / achievement.target) * 100}%` }} />
                                        </div>
                                        <span className="shrink-0 text-xs text-neutral-400">{progress}/{achievement.target}</span>
                                    </div>
                                )}
                            </div>
                            {earned ? (
                                <RibbonIcon className="h-[22px] w-[22px] shrink-0 text-amber-600" />
                            ) : (
                                <LockIcon className="h-[18px] w-[18px] shrink-0 text-neutral-300" />
                            )}
                        </article>
                    );
                })}
            </div>
        </section>
    );
}

// Badges: open mistakes, saved quizzes, and challenges waiting on the member's turn.
const quickAccess = ({ mistakesCount, savedCount, challengesCount }) => [
    { label: tk('For You'), icon: LightbulbIcon, route: 'for-you' },
    { label: tk('Mistakes'), icon: RefreshIcon, route: 'mistakes', count: mistakesCount },
    { label: tk('Saved'), icon: BookmarkIcon, route: 'saved', count: savedCount },
    { label: tk('Challenges'), icon: BoltIcon, route: 'challenges', count: challengesCount },
];

// The member's latest notifications, the same feed as the Notifications page.
function NotificationsBell({ feed }) {
    const t = useTrans();
    const [open, setOpen] = useState(false);
    const [notifications, setNotifications] = useState(feed.items);
    const [unreadCount, setUnreadCount] = useState(feed.unread);
    const containerRef = useRef(null);

    useEffect(() => {
        setNotifications(feed.items);
        setUnreadCount(feed.unread);
    }, [feed]);

    // Updated on screen straight away; the server request just persists it.
    const markAllRead = () => {
        setNotifications((items) => items.map((item) => ({ ...item, read: true })));
        setUnreadCount(0);
        router.post(route('notifications.read-all'), {}, { preserveScroll: true, preserveState: true });
    };

    const openItem = (item) => {
        setOpen(false);
        if (item.read) {
            router.visit(item.url ?? route('notifications'));
            return;
        }
        setNotifications((items) => items.map((entry) => (entry.id === item.id ? { ...entry, read: true } : entry)));
        setUnreadCount((count) => Math.max(0, count - 1));
        router.patch(route('notifications.read', item.id), {}, {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => router.visit(item.url ?? route('notifications')),
        });
    };

    useEffect(() => {
        if (!open) return;
        const onPointerDown = (event) => {
            if (containerRef.current && !containerRef.current.contains(event.target)) setOpen(false);
        };
        const onKeyDown = (event) => event.key === 'Escape' && setOpen(false);
        document.addEventListener('mousedown', onPointerDown);
        document.addEventListener('keydown', onKeyDown);
        return () => {
            document.removeEventListener('mousedown', onPointerDown);
            document.removeEventListener('keydown', onKeyDown);
        };
    }, [open]);

    return (
        <div className="relative" ref={containerRef}>
            <button
                type="button"
                onClick={() => setOpen((value) => !value)}
                aria-expanded={open}
                aria-haspopup="true"
                aria-label={t('Notifications')}
                className="relative flex h-11 w-11 items-center justify-center rounded-full border border-black/5 bg-white text-neutral-500 transition hover:bg-neutral-50"
            >
                <BellIcon className="h-5 w-5" />
                {unreadCount > 0 && (
                    <span className="absolute -right-1 -top-1 flex h-5 min-w-[20px] items-center justify-center rounded-full bg-brand px-1 text-[11px] font-semibold text-white ring-2 ring-white">
                        {unreadCount > 9 ? '9+' : unreadCount}
                    </span>
                )}
            </button>

            {open && (
                <div className="absolute right-0 top-full z-30 mt-2 w-80 overflow-hidden rounded-2xl border border-black/5 bg-white shadow-xl">
                    <div className="flex items-center justify-between border-b border-black/5 px-4 py-3">
                        <p className="font-semibold text-neutral-900">{t('Notifications')}</p>
                        {unreadCount > 0 && (
                            <button
                                type="button"
                                onClick={markAllRead}
                                className="text-xs font-semibold text-brand hover:underline"
                            >
                                {t('Mark all read')}
                            </button>
                        )}
                    </div>

                    {notifications.length === 0 ? (
                        <p className="px-4 py-8 text-center text-sm text-neutral-500">{t('No notifications yet')}</p>
                    ) : (
                        <ul className="max-h-80 divide-y divide-black/5 overflow-y-auto">
                            {notifications.map((item) => (
                                <li key={item.id}>
                                    <button
                                        type="button"
                                        onClick={() => openItem(item)}
                                        className={`flex w-full gap-3 px-4 py-3 text-left transition hover:bg-neutral-50 ${item.read ? '' : 'bg-brand/[0.03]'}`}
                                    >
                                        <NotificationBadge kind={item.kind} />
                                        <div className="min-w-0 flex-1">
                                            <div className="flex items-center gap-1.5">
                                                {!item.read && <span className="h-1.5 w-1.5 shrink-0 rounded-full bg-brand" />}
                                                <p className="text-sm font-medium text-neutral-900">{t(item.title, item.params)}</p>
                                            </div>
                                            <p className="mt-0.5 line-clamp-2 text-sm text-neutral-500">{t(item.body, item.params)}</p>
                                            <p className="mt-1 text-xs text-neutral-400">{relativeTime(Date.parse(item.at), t)}</p>
                                        </div>
                                    </button>
                                </li>
                            ))}
                        </ul>
                    )}

                    <Link
                        href={route('notifications')}
                        onClick={() => setOpen(false)}
                        className="block border-t border-black/5 px-4 py-2.5 text-center text-sm font-semibold text-brand hover:bg-neutral-50"
                    >
                        {t('See all')}
                    </Link>
                </div>
            )}
        </div>
    );
}

export default function Dashboard({
    streak,
    stats,
    resume,
    continuePracticing,
    recentQuizzes,
    achievements,
    savedCount,
    mistakesCount,
    challengesCount,
    notifications,
    goal,
}) {
    const t = useTrans();
    const { auth } = usePage().props;
    const mistakeCount = activeMistakes(readClearedMistakes(mistakeStorageKey(auth?.user?.id))).length;
    const firstName = auth.user.name.split(' ')[0];

    return (
        <AppShell
            eyebrow={t('Member')}
            title={t('Dashboard')}
            intro={t('Welcome back, :name.', { name: firstName })}
            action={<NotificationsBell feed={notifications} />}
        >
            <Head title={t('Your training')} />

            <div className="grid grid-cols-3 gap-2 sm:gap-4">
                <div className="rounded-2xl bg-neutral-100 px-3 py-3 sm:px-5 sm:py-4">
                    <FlameIcon className="h-5 w-5 text-brand sm:h-6 sm:w-6" />
                    <p className="mt-2 text-xl font-bold tracking-tight text-neutral-900 sm:mt-3 sm:text-3xl">{streak.current}</p>
                    <p className="mt-1 text-xs text-neutral-500 sm:text-sm">
                        {t('Day streak')} <span className="hidden text-neutral-400 sm:inline">· {t('best :count', { count: streak.longest })}</span>
                    </p>
                </div>
                <div className="rounded-2xl bg-neutral-100 px-3 py-3 sm:px-5 sm:py-4">
                    <TargetIcon className="h-5 w-5 text-brand sm:h-6 sm:w-6" />
                    <p className="mt-2 text-xl font-bold tracking-tight text-neutral-900 sm:mt-3 sm:text-3xl">
                        {stats.accuracy === null ? '—' : `${stats.accuracy}%`}
                    </p>
                    <p className="mt-1 text-xs text-neutral-500 sm:text-sm">{t('Accuracy')}</p>
                </div>
                <div className="rounded-2xl bg-neutral-100 px-3 py-3 sm:px-5 sm:py-4">
                    <BookIcon className="h-5 w-5 text-brand sm:h-6 sm:w-6" />
                    <p className="mt-2 text-xl font-bold tracking-tight text-neutral-900 sm:mt-3 sm:text-3xl">{stats.completed}</p>
                    <p className="mt-1 text-xs text-neutral-500 sm:text-sm">
                        {t('Quizzes done')}
                        {stats.inProgress > 0 && (
                            <span className="hidden text-neutral-400 sm:inline"> · {t(':count in progress', { count: stats.inProgress })}</span>
                        )}
                    </p>
                </div>
            </div>

            <section className="mt-8 grid gap-4 md:grid-cols-2">
                <div className="flex min-w-0 flex-col justify-center rounded-2xl bg-neutral-800 p-4 text-white xl:p-6">
                    <div className="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                        <h2 id="daily-goal-heading" className="text-sm font-semibold">{t("Today's goal")}</h2>
                        <p className="text-xs tabular-nums text-white/80 sm:text-sm">
                            {t(':done/:total questions', { done: goal.done, total: goal.target })}
                        </p>
                    </div>
                    <div
                        role="progressbar"
                        aria-labelledby="daily-goal-heading"
                        aria-valuemin={0}
                        aria-valuemax={goal.target}
                        aria-valuenow={goal.done}
                        className="mt-3 h-1.5 overflow-hidden rounded-full bg-white/20"
                    >
                        <div
                            className={`h-full rounded-full ${goal.done >= goal.target ? 'bg-emerald-400' : 'bg-white'}`}
                            style={{ width: `${Math.min(100, (goal.done / Math.max(1, goal.target)) * 100)}%` }}
                        />
                    </div>
                </div>
                {resume ? (
                    <Link
                        href={route('quiz.category', { category: resume.quiz.categorySlug, quiz: resume.quiz.slug })}
                        className="flex items-center gap-3 rounded-2xl bg-brand p-3.5 text-white transition hover:bg-brand-dark sm:items-start sm:gap-3 sm:p-4 xl:gap-4 xl:p-6"
                    >
                        <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-white/15 sm:h-9 sm:w-9 xl:h-12 xl:w-12">
                            <PlayIcon className="h-4 w-4 translate-x-0.5 sm:h-5 sm:w-5" />
                        </span>
                        <div className="min-w-0 flex-1 sm:hidden">
                            <p className="truncate text-xs text-white/80">{t('Continue where you left off')}</p>
                            <h3 className="truncate text-base font-bold leading-tight">{t(resume.quiz.title)}</h3>
                            <p className="truncate text-xs text-white/70">{t(resume.quiz.category)}</p>
                        </div>
                        <ChevronIcon className="h-4 w-4 shrink-0 text-white/60 sm:hidden" />

                        <div className="hidden min-w-0 flex-1 sm:block">
                            <p className="text-xs font-semibold uppercase tracking-[0.14em] text-white/70">
                                {t('Continue')} · {t(resume.quiz.category)}
                            </p>
                            <h3 className="mt-1 break-words text-xl font-bold leading-snug tracking-tight xl:text-2xl">
                                {t(resume.quiz.title)}
                            </h3>
                            <div className="mt-4 flex items-center gap-3">
                                <div className="h-1.5 flex-1 overflow-hidden rounded-full bg-white/25">
                                    <div className="h-full rounded-full bg-white" style={{ width: `${resume.progress}%` }} />
                                </div>
                                <span className="shrink-0 text-sm text-white/80">
                                    {resume.stopped_at_question}/{resume.quiz.question_count}
                                </span>
                            </div>
                        </div>
                        <ChevronIcon className="hidden h-4 w-4 shrink-0 text-white/60 sm:block xl:h-5 xl:w-5" />
                    </Link>
                ) : continuePracticing ? (
                    <Link
                        href={route('quiz.category', { category: continuePracticing.quiz.categorySlug, quiz: continuePracticing.quiz.slug })}
                        className="flex items-center gap-3 rounded-2xl bg-brand p-3.5 text-white transition hover:bg-brand-dark sm:items-start sm:gap-3 sm:p-4 xl:gap-4 xl:p-6"
                    >
                        <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-white/15 sm:h-9 sm:w-9 xl:h-12 xl:w-12">
                            <PlayIcon className="h-4 w-4 translate-x-0.5 sm:h-5 sm:w-5" />
                        </span>
                        <div className="min-w-0 flex-1 sm:hidden">
                            <p className="truncate text-xs text-white/80">{t('Continue practicing')}</p>
                            <h3 className="truncate text-base font-bold leading-tight">{t(continuePracticing.quiz.title)}</h3>
                            <p className="truncate text-xs text-white/70">{t(continuePracticing.quiz.category)}</p>
                        </div>
                        <ChevronIcon className="h-4 w-4 shrink-0 text-white/60 sm:hidden" />

                        <div className="hidden min-w-0 flex-1 sm:block">
                            <p className="text-xs font-semibold uppercase tracking-[0.14em] text-white/70">
                                {t('Continue practicing')} · {t(continuePracticing.quiz.category)}
                            </p>
                            <h3 className="mt-1 break-words text-xl font-bold leading-snug tracking-tight xl:text-2xl">
                                {t(continuePracticing.quiz.title)}
                            </h3>
                            <p className="mt-1.5 text-sm text-white/80">
                                {t('Last played :time', { time: continuePracticing.last_played_at })}
                            </p>
                        </div>
                        <ChevronIcon className="hidden h-4 w-4 shrink-0 text-white/60 sm:block xl:h-5 xl:w-5" />
                    </Link>
                ) : (
                    <Link
                        href={route('quiz.categories')}
                        className="flex items-center gap-3 rounded-2xl bg-brand p-3.5 text-white transition hover:bg-brand-dark sm:items-start sm:gap-3 sm:p-4 xl:gap-4 xl:p-6"
                    >
                        <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-white/15 sm:h-9 sm:w-9 xl:h-12 xl:w-12">
                            <PlayIcon className="h-4 w-4 translate-x-0.5 sm:h-5 sm:w-5" />
                        </span>
                        <div className="min-w-0 flex-1 sm:hidden">
                            <p className="truncate text-xs text-white/80">{t('New here?')}</p>
                            <h3 className="truncate text-base font-bold leading-tight">{t('Start here')}</h3>
                            <p className="truncate text-xs text-white/70">{t('Pick a category and take your first quiz.')}</p>
                        </div>
                        <ChevronIcon className="h-4 w-4 shrink-0 text-white/60 sm:hidden" />

                        <div className="hidden min-w-0 flex-1 sm:block">
                            <p className="text-xs font-semibold uppercase tracking-[0.14em] text-white/70">
                                {t('New here?')}
                            </p>
                            <h3 className="mt-1 text-xl font-bold tracking-tight sm:text-2xl">{t('Start here')}</h3>
                            <p className="mt-1.5 text-sm text-white/80">{t('Pick a category and take your first quiz.')}</p>
                        </div>
                        <ChevronIcon className="hidden h-4 w-4 shrink-0 text-white/60 sm:block xl:h-5 xl:w-5" />
                    </Link>
                )}
            </section>

            <section className="mt-8">
                <h2 className="text-lg font-semibold">{t('Quick Access')}</h2>

                <div className="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    {quickAccess({ mistakesCount, savedCount, challengesCount }).map((item) => (
                        <Link
                            key={item.label}
                            href={route(item.route)}
                            className="relative flex flex-col items-center gap-2 rounded-2xl border border-black/5 bg-white px-3 py-5 text-center transition hover:border-brand/15 hover:bg-brand/[0.04]"
                        >
                            <ChevronIcon className="absolute right-3 top-3 h-3.5 w-3.5 text-neutral-300" />
                            <span className="relative">
                                <item.icon className="h-6 w-6 text-neutral-500" />
                                {!!item.count && (
                                    <span className="absolute -right-2.5 -top-2 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-brand px-1 text-[10px] font-bold text-white ring-2 ring-white">
                                        {item.count > 99 ? '99+' : item.count}
                                    </span>
                                )}
                            </span>
                            <span className="text-sm font-medium text-neutral-700">{t(item.label)}</span>
                        </Link>
                    ))}
                </div>
            </section>

            <div className="mt-8 grid gap-8 lg:grid-cols-5">
                <section className="lg:col-span-3">
                    <h2 className="text-lg font-semibold">{t('Completed quizzes')}</h2>

                    <div className="mt-4 overflow-hidden rounded-2xl border border-black/5 bg-white">
                        {recentQuizzes.length === 0 ? (
                            <p className="px-5 py-8 text-sm text-neutral-500">{t("No completed quizzes yet. Finish one and it'll show up here.")}</p>
                        ) : (
                            <ul className="divide-y divide-black/5">
                                {recentQuizzes.map((attempt) => (
                                    <li key={attempt.id} className="flex items-center gap-4 px-5 py-4">
                                        <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-neutral-100 text-neutral-500">
                                            <QuizNoteIcon className="h-5 w-5" />
                                        </span>
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate font-semibold text-neutral-900">{t(attempt.quiz.title)}</p>
                                            <p className="mt-0.5 truncate text-sm text-neutral-500">
                                                {t(attempt.quiz.category)} · {attempt.last_played_at}
                                            </p>
                                        </div>
                                        <span className={`shrink-0 rounded-full px-3 py-1 text-sm font-bold ${scoreTone(attempt.score)}`}>
                                            {attempt.score}%
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                </section>

                <Achievements achievements={achievements} />
            </div>
        </AppShell>
    );
}
