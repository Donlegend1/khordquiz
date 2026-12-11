import { Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

export function Panel({ title, detail, children, action }) {
    return <section className="min-w-0 rounded-2xl border border-neutral-200 bg-white p-5 sm:p-6"><div className="mb-5 flex flex-wrap items-start justify-between gap-3"><div><h2 className="font-semibold text-neutral-900">{title}</h2>{detail && <p className="mt-1 text-sm leading-relaxed text-neutral-500">{detail}</p>}</div>{action}</div>{children}</section>;
}

export function Metric({ label, value, detail, tone = 'neutral' }) {
    const tones = { neutral: 'bg-white', blue: 'bg-sky-50', green: 'bg-emerald-50', amber: 'bg-amber-50' };
    return <div className={`rounded-2xl border border-black/5 p-5 ${tones[tone]}`}><p className="text-sm text-neutral-600">{label}</p><p className="mt-3 text-3xl font-bold tracking-tight text-neutral-900">{value}</p><p className="mt-2 text-xs leading-relaxed text-neutral-500">{detail}</p></div>;
}

export function Bars({ rows, unit = '', empty = 'No data yet.' }) {
    if (rows.length === 0) return <EmptyState>{empty}</EmptyState>;
    const max = Math.max(1, ...rows.map(row => row.value));
    return <ul className="space-y-4">{rows.map(row => <li key={row.label}><div className="mb-1.5 flex justify-between gap-4 text-sm"><span className="text-neutral-700">{row.label}</span><span className="font-semibold tabular-nums">{row.value.toLocaleString()}{unit}</span></div><div className="h-2 overflow-hidden rounded-full bg-neutral-100"><div className="h-full rounded-full bg-sky-600" style={{ width: `${row.value / max * 100}%` }} /></div></li>)}</ul>;
}

export function DataTable({ headings, rows, empty = 'No data yet.' }) {
    if (rows.length === 0) return <EmptyState>{empty}</EmptyState>;
    return <div className="overflow-x-auto"><table className="w-full text-left text-sm"><thead><tr>{headings.map(heading => <th key={heading} className="whitespace-nowrap border-b border-neutral-200 pb-3 pr-5 text-xs font-semibold text-neutral-500">{heading}</th>)}</tr></thead><tbody>{rows.map((row, index) => <tr key={index}>{row.map((cell, column) => <td key={column} className="border-b border-neutral-100 py-4 pr-5 align-top last:pr-0">{cell}</td>)}</tr>)}</tbody></table></div>;
}

export function EmptyState({ children }) {
    return <p className="rounded-xl bg-neutral-50 p-6 text-center text-sm text-neutral-500">{children}</p>;
}

/** Signups per bucket (a day, or a week for long periods), oldest first. */
export function SignupChart({ series }) {
    const max = Math.max(1, ...series.map(point => point.value));
    const total = series.reduce((sum, point) => sum + point.value, 0);
    return <>
        <div role="img" aria-label={`Signups over the period: ${series.map(point => `${point.label} ${point.value}`).join(', ')}`} className="flex h-40 items-end gap-1 sm:gap-1.5">
            {series.map(point => <div key={point.label} title={`${point.label}: ${point.value} signups`} className="flex h-full min-w-0 flex-1 items-end"><div className={`w-full rounded-t-md ${point.value ? 'bg-sky-500' : 'bg-neutral-100'}`} style={{ height: point.value ? `${point.value / max * 100}%` : '2px' }} /></div>)}
        </div>
        <div className="mt-3 flex justify-between text-xs text-neutral-500"><span>{series[0]?.label}</span><span>{series[series.length - 1]?.label}</span></div>
        {total === 0 && <p className="mt-3 text-xs text-neutral-500">No signups in this period.</p>}
    </>;
}

const EMPTY_FILTERS = { country: '', language: '', level: '', inactive: '', joined: '' };

/** Real members, filtered on the server; the first page of matches is listed. */
export function Audience({ audience, filters: initialFilters, limit }) {
    const [filters, setFilters] = useState({ ...EMPTY_FILTERS, ...Object.fromEntries(Object.entries(initialFilters ?? {}).filter(([, value]) => value != null)) });
    useEffect(() => setFilters({ ...EMPTY_FILTERS, ...Object.fromEntries(Object.entries(initialFilters ?? {}).filter(([, value]) => value != null)) }), [initialFilters]);

    const apply = (next) => {
        setFilters(next);
        const query = Object.fromEntries(Object.entries({ ...route().params, ...next, tab: 'Audience' }).filter(([, value]) => value !== '' && value != null));
        router.get(route('dashboard'), query, { preserveState: true, preserveScroll: true, replace: true, only: ['audience', 'filters'] });
    };

    const selects = { country: 'Country', language: 'Language', level: 'Skill level' };
    const inactiveChoices = ['7', '14', '30'];

    return <Panel title="Audience" detail="Your members, filtered by profile and activity.">
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            {Object.entries(selects).map(([key, label]) => <label key={key} className="text-xs font-semibold text-neutral-600">{label}<select value={filters[key]} onChange={event => apply({ ...filters, [key]: event.target.value })} className="mt-2 min-h-11 w-full rounded-xl border-neutral-300 text-sm"><option value="">All</option>{(audience.options[key] ?? []).map(choice => <option key={choice} value={choice}>{choice}</option>)}</select></label>)}
            <label className="text-xs font-semibold text-neutral-600">No practice for at least<select value={filters.inactive} onChange={event => apply({ ...filters, inactive: event.target.value })} className="mt-2 min-h-11 w-full rounded-xl border-neutral-300 text-sm"><option value="">Any</option>{inactiveChoices.map(days => <option key={days} value={days}>{days} days</option>)}</select></label>
            <label className="text-xs font-semibold text-neutral-600">Joined on or after<input type="date" value={filters.joined} onChange={event => apply({ ...filters, joined: event.target.value })} className="mt-2 min-h-11 w-full rounded-xl border-neutral-300 text-sm" /></label>
        </div>
        <div className="my-5 flex flex-wrap items-center justify-between gap-3">
            <p className="text-sm text-neutral-600">{audience.total.toLocaleString()} {audience.total === 1 ? 'member matches' : 'members match'}{audience.total > limit ? ` · showing the ${limit} who joined most recently` : ''}</p>
            <button type="button" onClick={() => apply(EMPTY_FILTERS)} className="min-h-11 px-3 text-sm font-semibold text-sky-700">Clear filters</button>
        </div>
        <DataTable
            headings={['Member', 'Country / language', 'Level', 'Last practice', 'Joined']}
            empty="No members match. Try clearing a filter."
            rows={audience.members.map(member => [
                <Link key="member" href={route('admin.users.show', member.id)} className="block hover:underline"><p className="font-semibold">{member.name}</p><p className="mt-1 text-xs text-neutral-500">{member.email}</p></Link>,
                `${member.country || '—'} · ${member.language}`,
                member.level || '—',
                member.last_practiced_on ?? 'Never',
                member.joined,
            ])}
        />
    </Panel>;
}
