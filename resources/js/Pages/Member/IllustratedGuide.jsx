import { useMemberAppearance } from '@/lib/preferences';
import { translateGuideHtml } from '@/lib/guideText';
import { useTrans } from '@/lib/i18n';
import { Head, Link, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import './illustratedGuide.css';

const guideSources = import.meta.glob('../../../../docs/guides/*.html', {
    query: '?raw',
    import: 'default',
});

function readSections(source, sectionLabel) {
    const doc = new DOMParser().parseFromString(source, 'text/html');
    const chapters = [...doc.querySelectorAll('body > article.page')];
    return chapters.map((chapter, index) => {
        chapter.querySelector(':scope > header')?.remove();
        chapter.querySelector(':scope > footer')?.remove();
        chapter.querySelectorAll('p.eyebrow').forEach((label) => {
            label.textContent = label.textContent.replace(/^\d+\s*\/\s*/, '');
        });

        if (index > 0) {
            chapter.querySelectorAll('h1').forEach((heading) => {
                const subheading = doc.createElement('h2');
                subheading.textContent = heading.textContent;
                heading.replaceWith(subheading);
            });
        }

        chapter.querySelectorAll('td, .index-row small').forEach((cell) => {
            const page = cell.textContent.trim().match(/^page\s+(\d+)$/i);
            if (!page || Number(page[1]) > chapters.length) return;

            const link = doc.createElement('a');
            link.href = `#guide-section-${page[1]}`;
            link.className = 'guide-section-link';
            link.textContent = sectionLabel;
            const destination = chapters[Number(page[1]) - 1]?.querySelector('h1, h2')?.textContent;
            if (destination) link.setAttribute('aria-label', `${sectionLabel} ${destination}`);
            cell.classList.add('guide-section-cell');
            cell.replaceChildren(link);
        });

        return chapter.querySelector(':scope > main')?.innerHTML ?? chapter.innerHTML;
    });
}

export default function IllustratedGuide({ guide, quiz }) {
    const t = useTrans();
    const { locale } = usePage().props;
    useMemberAppearance();
    const { slug, title } = guide;
    const backUrl = route('quiz.category', { category: slug, quiz });
    const pageLabel = t('Illustrated guide');
    const sectionLabel = t('View');
    const [content, setContent] = useState(null);
    const current = content?.slug === slug ? content : null;

    useEffect(() => {
        let disposed = false;
        const load = guideSources[`../../../../docs/guides/${slug}.html`];
        if (!load) {
            setContent({ slug, sections: [] });
            return;
        }
        load()
            .then((source) => {
                if (!disposed) setContent({ slug, sections: readSections(translateGuideHtml(source, t), sectionLabel) });
            })
            .catch(() => {
                if (!disposed) setContent({ slug, sections: [] });
            });
        return () => { disposed = true; };
        // t is a new function on every render; the locale is what changes its output.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [slug, locale, sectionLabel]);

    return (
        <main className="illustrated-guide">
            <Head title={`${t(title)} · ${pageLabel}`} />
            <header className="illustrated-guide-bar">
                <div className="illustrated-guide-bar-inner">
                    <span>{pageLabel}</span>
                    <Link href={backUrl} className="illustrated-guide-back" aria-label={t('Close illustrated guide')}>
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" className="h-4 w-4"><path d="m6 6 12 12M18 6 6 18" strokeLinecap="round" /></svg>
                        {t('Close')}
                    </Link>
                </div>
            </header>
            <div className="illustrated-guide-content">
                {!current ? (
                    <p role="status">{t('Loading guide…')}</p>
                ) : current.sections.length ? (
                    current.sections.map((html, index) => (
                        <article key={index} id={`guide-section-${index + 1}`} dangerouslySetInnerHTML={{ __html: html }} />
                    ))
                ) : (
                    <p role="status">{t('This guide could not be loaded.')}</p>
                )}
            </div>
        </main>
    );
}
