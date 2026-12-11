import AppShell from '@/Layouts/AppShell';
import { Head, router } from '@inertiajs/react';

export default function SiteSettings({ appsAvailable }) {
    function toggleApps() {
        router.put(route('admin.site-settings.update'), { apps_available: !appsAvailable }, { preserveScroll: true });
    }

    return (
        <AppShell eyebrow="Admin" title="Site settings" intro="Switches that change what visitors see on the public website.">
            <Head title="Site settings" />

            <section aria-label="Mobile apps" className="rounded-2xl border border-neutral-200 bg-white p-4 sm:p-5">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="max-w-xl">
                        <h2 className="font-semibold">Mobile apps are live in the stores</h2>
                        <p className="mt-1 text-sm text-neutral-600">
                            When on, the home page shows the App Store and Google Play download buttons. When off, it says the apps are coming soon.
                        </p>
                    </div>
                    <button
                        type="button"
                        role="switch"
                        aria-checked={appsAvailable}
                        aria-label="Mobile apps are live in the stores"
                        onClick={toggleApps}
                        className="flex min-h-11 items-center gap-2.5 text-sm font-semibold text-neutral-700"
                    >
                        <span className={`relative inline-flex h-6 w-11 shrink-0 rounded-full transition-colors ${appsAvailable ? 'bg-emerald-600' : 'bg-neutral-300'}`}>
                            <span className={`absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-transform ${appsAvailable ? 'translate-x-[22px]' : 'translate-x-0.5'}`} />
                        </span>
                        {appsAvailable ? 'Download buttons' : 'Coming soon'}
                    </button>
                </div>
            </section>
        </AppShell>
    );
}
