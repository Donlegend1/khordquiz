import AppShell from '@/Layouts/AppShell';
import { Head, router } from '@inertiajs/react';

function SettingSwitch({ label, description, checked, onLabel, offLabel, onToggle }) {
    return (
        <section aria-label={label} className="rounded-2xl border border-neutral-200 bg-white p-4 sm:p-5">
            <div className="flex flex-wrap items-start justify-between gap-4">
                <div className="max-w-xl">
                    <h2 className="font-semibold">{label}</h2>
                    <p className="mt-1 text-sm text-neutral-600">{description}</p>
                </div>
                <button
                    type="button"
                    role="switch"
                    aria-checked={checked}
                    aria-label={label}
                    onClick={onToggle}
                    className="flex min-h-11 items-center gap-2.5 text-sm font-semibold text-neutral-700"
                >
                    <span className={`relative inline-flex h-6 w-11 shrink-0 rounded-full transition-colors ${checked ? 'bg-emerald-600' : 'bg-neutral-300'}`}>
                        <span className={`absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-transform ${checked ? 'translate-x-[22px]' : 'translate-x-0.5'}`} />
                    </span>
                    {checked ? onLabel : offLabel}
                </button>
            </div>
        </section>
    );
}

export default function SiteSettings({ appsAvailable, signupsOpen }) {
    function update(field, value) {
        router.put(route('admin.site-settings.update'), { [field]: value }, { preserveScroll: true });
    }

    return (
        <AppShell eyebrow="Admin" title="Site settings" intro="Switches that change what visitors see on the public website.">
            <Head title="Site settings" />

            <div className="space-y-4">
                <SettingSwitch
                    label="Sign-ups are open"
                    description="When on, visitors can start a free trial and create an account. When off, the signup and register pages say sign-ups are closed and no new accounts can be created, on the website or in the app. Invite links you've shared keep working."
                    checked={signupsOpen}
                    onLabel="Open"
                    offLabel="Closed"
                    onToggle={() => update('signups_open', !signupsOpen)}
                />

                <SettingSwitch
                    label="Mobile apps are live in the stores"
                    description="When on, the home page shows the App Store and Google Play download buttons. When off, it says the apps are coming soon."
                    checked={appsAvailable}
                    onLabel="Download buttons"
                    offLabel="Coming soon"
                    onToggle={() => update('apps_available', !appsAvailable)}
                />
            </div>
        </AppShell>
    );
}
