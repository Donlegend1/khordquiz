import { useTrans } from '@/lib/i18n';
import { Link } from '@inertiajs/react';

export default function Breadcrumbs({ current }) {
    const t = useTrans();

    return (
        <nav aria-label={t('Breadcrumb')}>
            <ol className="flex items-center gap-2 text-sm text-neutral-500">
                <li>
                    <Link href="/" className="hover:text-brand">
                        {t('Home')}
                    </Link>
                </li>
                <li aria-hidden="true">/</li>
                <li aria-current="page" className="text-neutral-700">
                    {current}
                </li>
            </ol>
        </nav>
    );
}
