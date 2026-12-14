import AppShell from '@/Layouts/AppShell';
import { Audience, Bars, DataTable, EmptyState, Metric, Panel, SignupChart } from '@/Components/Admin/AnalyticsPreview';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

const tabs = ['Overview', 'Audience', 'Marketing', 'SEO'];
const mutedButton = 'inline-flex min-h-11 items-center justify-center rounded-xl border border-neutral-300 bg-white px-4 text-sm font-semibold text-neutral-700 hover:bg-neutral-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700';
const AUDIENCE_LIMIT = 50;

const percent = (part, whole) => (whole > 0 ? `${Math.round((part / whole) * 100)}%` : '—');

function NotConnected({ title, detail }) {
    return <Panel title={title} detail={detail} action={<span className="rounded-full bg-neutral-100 px-3 py-1 text-xs font-semibold text-neutral-500">Not connected</span>}>
        <EmptyState>No data is collected for this yet, so there is nothing to show.</EmptyState>
    </Panel>;
}

export default function Dashboard({ stats, period, analytics, audience, filters }) {
    const [tab, setTab] = useState(() => (tabs.includes(route().params.tab) ? route().params.tab : 'Overview'));
    const [dates, setDates] = useState({ start: period.start, end: period.end });

    const reload = (params) => router.get(route('dashboard'), Object.fromEntries(Object.entries({ ...route().params, ...params }).filter(([, value]) => value !== '' && value != null)), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: ['period', 'analytics'],
    });
    const changeRange = (range) => (range === 'custom' ? reload({ range, start: dates.start, end: dates.end }) : reload({ range, start: null, end: null }));
    const changeDates = (next) => {
        setDates(next);
        if (next.start && next.end && next.start <= next.end) reload({ range: 'custom', ...next });
    };

    const { signups, signupChange, activeLearners, answeredFirst, completedFirst, returned } = analytics;
    const changeText = signupChange === null ? 'No signups in the previous period to compare with' : `${signupChange >= 0 ? '↑' : '↓'} ${Math.abs(signupChange)}% compared with the previous period`;

    return <AppShell eyebrow="Admin" title="Overview" intro="Understand your audience, growth and learning activity." action={<Link className={mutedButton} href={route('admin.users.index')}>Manage users</Link>}>
        <Head title="Admin overview" />
        <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div aria-label="Admin analytics sections" className="flex max-w-full flex-wrap gap-1 rounded-xl border border-neutral-200 bg-white p-1">{tabs.map(item => <button key={item} type="button" aria-pressed={tab === item} onClick={() => setTab(item)} className={`min-h-11 rounded-lg px-4 text-sm font-semibold focus-visible:outline focus-visible:outline-2 focus-visible:outline-sky-700 ${tab === item ? 'bg-neutral-900 text-white' : 'text-neutral-600 hover:bg-neutral-50'}`}>{item}</button>)}</div>
            {tab === 'Overview' && <label className="flex items-center gap-3 text-sm font-medium text-neutral-600">Period<select value={period.range} onChange={event => changeRange(event.target.value)} className="min-h-11 rounded-xl border-neutral-300 bg-white text-sm"><option value="7">Last 7 days</option><option value="30">Last 30 days</option><option value="90">Last 90 days</option><option value="custom">Custom range</option></select></label>}
        </div>
        {period.range === 'custom' && tab === 'Overview' && <div className="mb-6 flex flex-wrap items-end gap-4 rounded-xl bg-white p-4">{['start', 'end'].map(key => <label key={key} className="text-xs font-semibold text-neutral-600">{key === 'start' ? 'Start date' : 'End date'}<input type="date" value={dates[key]} min={key === 'end' ? dates.start : undefined} max={key === 'start' ? dates.end || undefined : undefined} onChange={event => changeDates({ ...dates, [key]: event.target.value })} className="mt-2 block min-h-11 rounded-lg border-neutral-300 text-sm" /></label>)}<p className="text-xs text-neutral-500">Showing {period.start} to {period.end}.</p></div>}

        {tab === 'Overview' && <div className="space-y-6">
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <Metric label="New signups" value={signups.toLocaleString()} detail={changeText} tone="blue" />
                <Metric label="Active learners" value={activeLearners.toLocaleString()} detail="Unique members who answered a question in this period" tone="green" />
                <Metric label="First-quiz completion" value={percent(completedFirst, signups)} detail={`${completedFirst} of ${signups} new members have completed a quiz`} />
                <Metric label="Returned within 7 days" value={percent(returned.returned, returned.eligible)} detail={returned.eligible ? `${returned.returned} of ${returned.eligible} new members who joined at least a week ago practised again in their first week` : 'No new members have had a full week yet'} tone="amber" />
            </div>
            <div className="grid gap-6 xl:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)]">
                <Panel title="New signups" detail={`${period.start} to ${period.end}, per ${analytics.signupBucket}.`}><SignupChart series={analytics.signupSeries} /></Panel>
                <Panel title="From signup to practice" detail="Members who joined in this period, and how far they have got."><Bars rows={[{ label: 'Created an account', value: signups }, { label: 'Answered their first question', value: answeredFirst }, { label: 'Completed their first quiz', value: completedFirst }]} /></Panel>
            </div>
            <div className="grid gap-6 lg:grid-cols-2">
                <Panel title="Member countries" detail="Self-reported profile country, not visitor location. All members."><Bars rows={analytics.countries} empty="No members have set a country yet." />{analytics.countryMissing > 0 && <p className="mt-5 rounded-lg bg-neutral-50 p-3 text-xs text-neutral-500">Country not provided: {analytics.countryMissing.toLocaleString()} {analytics.countryMissing === 1 ? 'member' : 'members'}</p>}</Panel>
                <Panel title="Preferred languages" detail="The app language each member has chosen. All members."><Bars rows={analytics.languages} empty="No members yet." /></Panel>
            </div>
            <Panel title="Popular quiz categories" detail="Distinct learners and completed runs in this period, including retries."><DataTable headings={['Category', 'Learners', 'Completed runs']} empty="No quizzes were completed in this period." rows={analytics.categories.map(row => [row.category, row.learners.toLocaleString(), row.completed.toLocaleString()])} /></Panel>
        </div>}

        {tab === 'Audience' && <Audience audience={audience} filters={filters} limit={AUDIENCE_LIMIT} />}

        {tab === 'Marketing' && <div className="space-y-6">
            <NotConnected title="Traffic sources" detail="Where visitors discover the site. Needs visitor tracking, which isn't set up." />
            <NotConnected title="Campaign performance" detail="Results for tagged campaign links. Needs campaign attribution, which isn't set up." />
            <NotConnected title="Email audience" detail="Marketing email segments. Members can't opt into marketing emails yet, and email sending isn't connected." />
        </div>}

        {tab === 'SEO' && <div className="space-y-6">
            <NotConnected title="Google Search performance" detail="Clicks, impressions and positions from Google Search Console." />
            <NotConnected title="Top search queries" detail="Searches that lead visitors to KhordQuiz, from Google Search Console." />
            <NotConnected title="Top landing pages" detail="Public pages visitors enter from search, from Google Search Console." />
        </div>}

        <section className="mt-8 rounded-2xl border border-neutral-200 bg-white p-5 sm:p-6"><div className="flex flex-wrap items-center justify-between gap-4"><div><h2 className="font-semibold">Catalog management</h2><p className="mt-1 text-sm text-neutral-500">{stats?.publishedQuizzes ?? '—'} published quizzes · existing live catalog</p></div><div className="flex flex-wrap gap-3"><Link href={route('admin.quizzes.index')} className={mutedButton}>Manage quizzes</Link><Link href={route('admin.quizzes.create')} className="inline-flex min-h-11 items-center rounded-xl bg-brand px-4 text-sm font-semibold text-white hover:bg-brand-dark">Add quiz</Link></div></div></section>
    </AppShell>;
}
