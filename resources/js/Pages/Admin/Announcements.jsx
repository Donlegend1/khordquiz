import AppShell from '@/Layouts/AppShell';
import { Head, useForm } from '@inertiajs/react';

const primaryButton = 'inline-flex min-h-11 items-center justify-center rounded-xl bg-neutral-900 px-5 text-sm font-semibold text-white hover:bg-neutral-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700 disabled:cursor-default disabled:opacity-40';
const input = 'min-h-11 w-full rounded-xl border-neutral-300 text-sm';

const TITLE_MAX = 120;
const BODY_MAX = 500;

export default function Announcements({ recipientCount }) {
    const form = useForm({ title: '', body: '', url: '' });
    const members = `${recipientCount} ${recipientCount === 1 ? 'member' : 'members'}`;

    function send(event) {
        event.preventDefault();
        if (!window.confirm(`Send "${form.data.title}" to ${members}? This can't be undone.`)) {
            return;
        }
        form.post(route('admin.announcements.store'), { preserveScroll: true, onSuccess: () => form.reset() });
    }

    return (
        <AppShell
            eyebrow="Admin"
            title="Announcements"
            intro="Tell members about new quizzes or features. It lands in their Notifications (web and app), and by email for members who chose email in Settings. Members who switched notifications off won't get it."
        >
            <Head title="Announcements" />

            <section aria-label="New announcement" className="rounded-2xl border border-neutral-200 bg-white p-4 sm:p-5">
                <h2 className="mb-3 font-semibold">New announcement</h2>
                <form onSubmit={send} className="grid gap-4">
                    <label>
                        <span className="mb-1.5 block text-sm font-medium text-neutral-700">Headline</span>
                        <input
                            value={form.data.title}
                            onChange={(e) => form.setData('title', e.target.value)}
                            maxLength={TITLE_MAX}
                            placeholder="e.g. New: Modal Voicings quizzes"
                            required
                            className={input}
                        />
                        {form.errors.title && <p className="mt-1 text-xs text-red-600">{form.errors.title}</p>}
                    </label>
                    <label>
                        <span className="mb-1.5 flex justify-between text-sm font-medium text-neutral-700">
                            Message
                            <span className="font-normal text-neutral-400">
                                {form.data.body.length}/{BODY_MAX}
                            </span>
                        </span>
                        <textarea
                            value={form.data.body}
                            onChange={(e) => form.setData('body', e.target.value)}
                            maxLength={BODY_MAX}
                            rows={3}
                            placeholder="One or two sentences on what's new."
                            required
                            className={`${input} py-2.5`}
                        />
                        {form.errors.body && <p className="mt-1 text-xs text-red-600">{form.errors.body}</p>}
                    </label>
                    <label>
                        <span className="mb-1.5 block text-sm font-medium text-neutral-700">
                            Link <span className="font-normal text-neutral-400">(optional)</span>
                        </span>
                        <input
                            value={form.data.url}
                            onChange={(e) => form.setData('url', e.target.value)}
                            maxLength={255}
                            placeholder="/quiz/modal-voicings"
                            className={input}
                        />
                        <p className="mt-1 text-xs text-neutral-500">Where tapping the notification goes. A page on this site (starting with /) or an https:// address.</p>
                        {form.errors.url && <p className="mt-1 text-xs text-red-600">{form.errors.url}</p>}
                    </label>
                    <div className="flex flex-wrap items-center gap-3">
                        <button disabled={form.processing || !form.data.title.trim() || !form.data.body.trim()} className={primaryButton}>
                            Send to {members}
                        </button>
                    </div>
                </form>
            </section>
        </AppShell>
    );
}
