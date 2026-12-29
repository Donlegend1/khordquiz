import { SUPPORT_EMAIL } from '@/data/contact';
import { tk, useTrans } from '@/lib/i18n';

const links = [
    { label: tk('About KhordQuiz'), href: '/about' },
    { label: tk('Pricing'), href: '/#pricing' },
    { label: tk('FAQs'), href: '/#faqs' },
    { label: tk('Contact'), href: '/contact' },
    { label: tk('Privacy Policy'), href: '/privacy-policy' },
    { label: tk('Terms of Use'), href: '/terms' },
];

const linkClass = 'underline-offset-4 transition hover:text-white hover:underline';

export default function SiteFooter() {
    const t = useTrans();

    return (
        <footer className="border-t border-white/5 bg-[#1b1c1e]">
            <div className="mx-auto flex max-w-7xl flex-col items-center gap-4 px-6 py-6 text-sm text-gray-300 lg:px-[100px]">
                <nav aria-label={t('Footer')} className="flex flex-wrap items-center justify-center gap-x-6 gap-y-2 sm:w-full sm:justify-between">
                    {links.map((link) => (
                        <a key={link.href} href={link.href} className={linkClass}>
                            {t(link.label)}
                        </a>
                    ))}
                </nav>
                <div className="flex flex-col items-center gap-2 border-t border-white/5 pt-4 sm:w-full sm:flex-row sm:justify-between">
                    <p>{t('© :year KhordQuiz · All Rights Reserved.', { year: new Date().getFullYear() })}</p>
                    <a href={`mailto:${SUPPORT_EMAIL}`} className={linkClass}>
                        {SUPPORT_EMAIL}
                    </a>
                </div>
            </div>
        </footer>
    );
}
