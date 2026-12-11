// Shared look for a notification: its kind's tinted icon badge and a short
// relative timestamp. Used by the Notifications page and the dashboard bell.

const HOUR = 60 * 60 * 1000;
const DAY = 24 * HOUR;

export const NOTIFICATION_BADGES = {
    challenge: { bg: 'bg-rose-50', color: 'text-brand' },
    'friend-perfect': { bg: 'bg-violet-50', color: 'text-violet-600' },
    general: { bg: 'bg-neutral-100', color: 'text-neutral-500' },
    milestone: { bg: 'bg-amber-50', color: 'text-amber-700' },
    news: { bg: 'bg-indigo-50', color: 'text-indigo-600' },
    payment: { bg: 'bg-sky-50', color: 'text-sky-600' },
    perfect: { bg: 'bg-amber-50', color: 'text-amber-700' },
    reminder: { bg: 'bg-emerald-50', color: 'text-emerald-700' },
    support: { bg: 'bg-sky-50', color: 'text-sky-600' },
    streak: { bg: 'bg-orange-50', color: 'text-amber-700' },
};

/** Relative time for a millisecond timestamp, e.g. "3h ago". */
export function relativeTime(at, t) {
    const diff = Date.now() - at;
    if (diff < 60_000) return t('Just now');
    if (diff < HOUR) return t(':countm ago', { count: Math.floor(diff / 60_000) });
    if (diff < DAY) return t(':counth ago', { count: Math.floor(diff / HOUR) });
    return t(':countd ago', { count: Math.floor(diff / DAY) });
}

export function NotificationIcon({ kind, className }) {
    switch (kind) {
        case 'perfect':
            return (
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" className={className}>
                    <path d="M8 4h8v5a4 4 0 01-8 0V4z" />
                    <path d="M8 5H5a3 3 0 003 3M16 5h3a3 3 0 01-3 3" />
                    <path d="M12 13v3M9 20h6M10 20v-2.5h4V20" />
                </svg>
            );
        case 'challenge':
            return (
                <svg viewBox="0 0 24 24" fill="currentColor" stroke="none" className={className}>
                    <path d="M13 2L4 14h6l-1 8 9-12h-6l1-8z" />
                </svg>
            );
        case 'friend-perfect':
            return (
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" className={className}>
                    <path d="M12 3l1.6 3.8L17 8l-3.4 1.6L12 13l-1.6-3.4L7 8l3.4-1.2z" />
                    <path d="M18 14l.9 2 2.1.9-2.1.9-.9 2-.9-2L15 16.9l2.1-.9z" />
                </svg>
            );
        case 'support':
            return (
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" className={className}>
                    <path d="M4 5.5h16v10H9l-5 4z" />
                </svg>
            );
        case 'milestone':
            return (
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" className={className}>
                    <circle cx="12" cy="9" r="5.5" />
                    <path d="M12 6.5l.8 1.7 1.8.2-1.3 1.2.4 1.8-1.7-.9-1.7.9.4-1.8-1.3-1.2 1.8-.2z" />
                    <path d="M8.5 13.5L7 21l5-2.5 5 2.5-1.5-7.5" />
                </svg>
            );
        case 'news':
            return (
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" className={className}>
                    <path d="M4 10v4h3l6 4V6l-6 4H4z" />
                    <path d="M16.5 9a4 4 0 010 6M19 6.5a7.5 7.5 0 010 11" />
                </svg>
            );
        case 'reminder':
            return (
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" className={className}>
                    <circle cx="12" cy="12" r="8.5" />
                    <path d="M12 7.5V12l3 2" />
                </svg>
            );
        case 'streak':
            return (
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" className={className}>
                    <path d="M12 2.5c1 3 .5 4.5-1 6-2 2-3 3.8-3 6a4 4 0 008 0c0-1.3-.5-2-1-2.8.9.4 2 1.6 2 3.8a5 5 0 01-10 0c0-4.2 3-6 4-8.2.6-1.3.7-2.8 1-4.8z" />
                </svg>
            );
        case 'payment':
            return (
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" className={className}>
                    <rect x="3.5" y="5.5" width="17" height="13" rx="2" />
                    <path d="M3.5 10h17" />
                </svg>
            );
        default:
            return (
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" className={className}>
                    <path d="M6 9a6 6 0 1112 0c0 4.2 1.3 5.6 1.5 6H4.5c.2-.4 1.5-1.8 1.5-6z" />
                    <path d="M10.3 19a1.8 1.8 0 003.4 0" />
                </svg>
            );
    }
}

export default function NotificationBadge({ kind, className = 'h-9 w-9', iconClassName = 'h-4 w-4' }) {
    const badge = NOTIFICATION_BADGES[kind] ?? NOTIFICATION_BADGES.general;

    return (
        <span className={`flex shrink-0 items-center justify-center rounded-full ${badge.bg} ${badge.color} ${className}`}>
            <NotificationIcon kind={kind} className={iconClassName} />
        </span>
    );
}
