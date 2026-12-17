import AppShell from '@/Layouts/AppShell';
import { Head, router } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import { tk, useTrans } from '@/lib/i18n';
import NotificationBadge, { relativeTime } from '@/Components/NotificationBadge';

const DAY = 24 * 60 * 60 * 1000;

const BUCKETS = [tk('Today'), tk('Yesterday'), tk('This Week'), tk('Earlier')];
function bucketFor(at) {
    const diff = Date.now() - at;
    if (diff < DAY) return 'Today';
    if (diff < 2 * DAY) return 'Yesterday';
    if (diff < 7 * DAY) return 'This Week';
    return 'Earlier';
}

function BellOffIcon(props) {
    return (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <path d="M6 9a6 6 0 1112 0c0 4.2 1.3 5.6 1.5 6H4.5c.2-.4 1.5-1.8 1.5-6z" />
            <path d="M10.3 19a1.8 1.8 0 003.4 0" />
        </svg>
    );
}

// The server sends ISO timestamps; the helpers above work in milliseconds.
function withTimestamps(items) {
    return items.map((item) => ({ ...item, at: Date.parse(item.at) }));
}

export default function Notifications({ notifications: initialNotifications }) {
    const t = useTrans();
    const [notifications, setNotifications] = useState(() => withTimestamps(initialNotifications));

    useEffect(() => setNotifications(withTimestamps(initialNotifications)), [initialNotifications]);
    const hasUnread = notifications.some((item) => !item.read);

    const groups = useMemo(
        () =>
            BUCKETS.map((bucket) => ({
                bucket,
                items: notifications.filter((item) => bucketFor(item.at) === bucket),
            })).filter((group) => group.items.length > 0),
        [notifications],
    );

    // Updated on screen straight away; the server request just persists it.
    function markAllRead() {
        setNotifications((current) => current.map((item) => (item.read ? item : { ...item, read: true })));
        router.post(route('notifications.read-all'), {}, { preserveScroll: true, preserveState: true });
    }

    // Notifications about something specific (e.g. a support reply) open it.
    function open(item) {
        if (!item.read) {
            setNotifications((current) => current.map((entry) => (entry.id === item.id ? { ...entry, read: true } : entry)));
            router.patch(route('notifications.read', item.id), {}, {
                preserveScroll: true,
                preserveState: true,
                onFinish: () => item.url && router.visit(item.url),
            });
            return;
        }

        if (item.url) {
            router.visit(item.url);
        }
    }

    return (
        <AppShell
            eyebrow={t('Member')}
            title={t('Notifications')}
            intro={t('Perfect scores, challenge results and other updates.')}
            action={
                hasUnread && (
                    <button type="button" onClick={markAllRead} className="text-sm font-semibold text-brand hover:text-brand-dark">
                        {t('Mark all read')}
                    </button>
                )
            }
        >
            <Head title={t('Notifications')} />

            {groups.length === 0 ? (
                <div className="flex flex-col items-center rounded-2xl border border-dashed border-neutral-300 bg-white px-5 py-16 text-center">
                    <span className="flex h-16 w-16 items-center justify-center rounded-full bg-rose-50 text-brand">
                        <BellOffIcon className="h-7 w-7" />
                    </span>
                    <p className="mt-4 text-base font-semibold text-neutral-900">{t('No notifications yet')}</p>
                    <p className="mt-1 max-w-xs text-sm text-neutral-500">
                        {t("Perfect scores, challenge results and other updates will show up here once you've got some.")}
                    </p>
                </div>
            ) : (
                <div className="space-y-6">
                    {groups.map((group) => (
                        <div key={group.bucket}>
                            <p className="mb-2 px-1 text-xs font-bold uppercase tracking-wide text-neutral-400">{t(group.bucket)}</p>
                            <div className="space-y-2.5">
                                {group.items.map((item) => {
                                    return (
                                        <button
                                            key={item.id}
                                            type="button"
                                            onClick={() => open(item)}
                                            className={`relative flex w-full items-start gap-3 rounded-2xl border px-4 py-3.5 text-left transition-colors duration-150 ${
                                                item.read ? 'border-black/5 bg-white hover:bg-neutral-50' : 'border-rose-100 bg-rose-50/60 hover:bg-rose-50'
                                            }`}
                                        >
                                            <NotificationBadge kind={item.kind} />
                                            <div className="min-w-0 flex-1">
                                                <div className="flex items-center gap-2">
                                                    <p className="flex-1 truncate text-sm font-bold text-neutral-900">{t(item.title, item.params)}</p>
                                                    <span className="shrink-0 text-xs text-neutral-400">{relativeTime(item.at, t)}</span>
                                                </div>
                                                <p className="mt-0.5 line-clamp-2 text-sm text-neutral-600">{t(item.body, item.params)}</p>
                                            </div>
                                            {!item.read && <span className="absolute right-3 top-3 h-2 w-2 rounded-full bg-sky-500" />}
                                        </button>
                                    );
                                })}
                            </div>
                        </div>
                    ))}
                </div>
            )}
        </AppShell>
    );
}
