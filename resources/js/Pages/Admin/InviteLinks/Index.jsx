import AppShell from '@/Layouts/AppShell';
import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

const button = 'inline-flex min-h-11 items-center justify-center rounded-xl border border-neutral-300 bg-white px-4 text-sm font-semibold text-neutral-700 hover:bg-neutral-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700 disabled:cursor-default disabled:opacity-40';
const primaryButton = 'inline-flex min-h-11 items-center justify-center rounded-xl bg-neutral-900 px-5 text-sm font-semibold text-white hover:bg-neutral-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700 disabled:cursor-default disabled:opacity-40';
const input = 'min-h-11 w-full rounded-xl border-neutral-300 text-sm';

const monthsLabel = (months) => `${months} ${months === 1 ? 'month' : 'months'} free`;

function CopyButton({ url }) {
    const [copied, setCopied] = useState(false);

    async function copy() {
        try {
            await navigator.clipboard.writeText(url);
        } catch {
            window.prompt('Copy this invite link:', url);
            return;
        }
        setCopied(true);
        setTimeout(() => setCopied(false), 2000);
    }

    return (
        <button type="button" onClick={copy} className={button}>
            {copied ? 'Copied!' : 'Copy link'}
        </button>
    );
}

function Toggle({ link }) {
    return (
        <button
            type="button"
            role="switch"
            aria-checked={link.is_active}
            aria-label={`Free months for "${link.name}"`}
            onClick={() => router.post(route('admin.invite-links.toggle', link.id), {}, { preserveScroll: true })}
            className="flex min-h-11 items-center gap-2.5 text-sm font-semibold text-neutral-700"
        >
            <span className={`relative inline-flex h-6 w-11 shrink-0 rounded-full transition-colors ${link.is_active ? 'bg-emerald-600' : 'bg-neutral-300'}`}>
                <span className={`absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-transform ${link.is_active ? 'translate-x-[22px]' : 'translate-x-0.5'}`} />
            </span>
            {link.is_active ? 'On' : 'Off'}
        </button>
    );
}

function LinkRow({ link, maxMonths }) {
    const [editing, setEditing] = useState(false);
    const form = useForm({ name: link.name, months: link.months });

    function save(event) {
        event.preventDefault();
        form.put(route('admin.invite-links.update', link.id), { preserveScroll: true, onSuccess: () => setEditing(false) });
    }

    function destroy() {
        if (window.confirm(`Delete "${link.name}"? The link will stop working. Members who already got free months keep them.`)) {
            router.delete(route('admin.invite-links.destroy', link.id), { preserveScroll: true });
        }
    }

    return (
        <li className="px-5 py-4">
            {editing ? (
                <form onSubmit={save} className="grid gap-3 sm:grid-cols-[1fr_10rem_auto] sm:items-start">
                    <label>
                        <span className="sr-only">Name</span>
                        <input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} maxLength={100} required className={input} />
                        {form.errors.name && <p className="mt-1 text-xs text-red-600">{form.errors.name}</p>}
                    </label>
                    <label>
                        <span className="sr-only">Free months</span>
                        <input type="number" min={1} max={maxMonths} value={form.data.months} onChange={(e) => form.setData('months', e.target.value)} required className={input} />
                        {form.errors.months && <p className="mt-1 text-xs text-red-600">{form.errors.months}</p>}
                    </label>
                    <div className="flex gap-2">
                        <button disabled={form.processing} className={primaryButton}>Save</button>
                        <button
                            type="button"
                            onClick={() => {
                                form.reset();
                                form.clearErrors();
                                setEditing(false);
                            }}
                            className={button}
                        >
                            Cancel
                        </button>
                    </div>
                </form>
            ) : (
                <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:gap-6">
                    <div className="min-w-0 flex-1">
                        <div className="mb-1 flex flex-wrap items-center gap-2">
                            <p className="font-semibold text-neutral-900">{link.name}</p>
                            <span className={`rounded-full px-2.5 py-0.5 text-xs font-semibold ${link.is_active ? 'bg-emerald-50 text-emerald-800' : 'bg-neutral-100 text-neutral-600'}`}>
                                {link.is_active ? monthsLabel(link.months) : 'No free months (off)'}
                            </span>
                        </div>
                        <p className="truncate font-mono text-xs text-neutral-500">{link.url}</p>
                        <p className="mt-1 text-xs text-neutral-500">
                            {link.members_count} {link.members_count === 1 ? 'member' : 'members'} got free months · Created {link.created_at}
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <Toggle link={link} />
                        <CopyButton url={link.url} />
                        <button type="button" onClick={() => setEditing(true)} className={button}>
                            Edit
                        </button>
                        <button type="button" onClick={destroy} className={`${button} text-red-700`}>
                            Delete
                        </button>
                    </div>
                </div>
            )}
        </li>
    );
}

export default function InviteLinksIndex({ links, maxMonths }) {
    const form = useForm({ name: '', months: 1 });

    function create(event) {
        event.preventDefault();
        form.post(route('admin.invite-links.store'), { preserveScroll: true, onSuccess: () => form.reset() });
    }

    return (
        <AppShell
            eyebrow="Admin"
            title="Invite links"
            intro="Share a link with new members. Anyone who creates an account through it gets the free months you set. Switch a link off to stop giving free months — people can still sign up through it."
        >
            <Head title="Invite links" />

            <section aria-label="Create an invite link" className="mb-6 rounded-2xl border border-neutral-200 bg-white p-4 sm:p-5">
                <h2 className="mb-3 font-semibold">New invite link</h2>
                <form onSubmit={create} className="grid gap-3 sm:grid-cols-[1fr_10rem_auto] sm:items-end">
                    <label>
                        <span className="mb-1.5 block text-sm font-medium text-neutral-700">Name</span>
                        <input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} maxLength={100} placeholder="e.g. Choir members, December promo" required className={input} />
                        {form.errors.name && <p className="mt-1 text-xs text-red-600">{form.errors.name}</p>}
                    </label>
                    <label>
                        <span className="mb-1.5 block text-sm font-medium text-neutral-700">Free months</span>
                        <input type="number" min={1} max={maxMonths} value={form.data.months} onChange={(e) => form.setData('months', e.target.value)} required className={input} />
                        {form.errors.months && <p className="mt-1 text-xs text-red-600">{form.errors.months}</p>}
                    </label>
                    <button disabled={form.processing} className={primaryButton}>
                        Create link
                    </button>
                </form>
            </section>

            {links.length === 0 ? (
                <div className="rounded-2xl border border-neutral-200 bg-white px-5 py-12 text-center">
                    <h2 className="font-semibold">No invite links yet</h2>
                    <p className="mt-2 text-sm text-neutral-500">Create one above, then copy it and send it to new members.</p>
                </div>
            ) : (
                <ul className="divide-y divide-neutral-100 overflow-hidden rounded-2xl border border-neutral-200 bg-white">
                    {links.map((link) => (
                        <LinkRow key={`${link.id}-${link.name}-${link.months}`} link={link} maxMonths={maxMonths} />
                    ))}
                </ul>
            )}
        </AppShell>
    );
}
