import ContactSection from '@/Components/Site/Contact';
import PageHeader from '@/Components/Site/PageHeader';
import Seo from '@/Components/Site/Seo';
import SiteLayout from '@/Layouts/SiteLayout';
import { useTrans } from '@/lib/i18n';

export default function Contact() {
    const t = useTrans();

    return (
        <SiteLayout>
            <Seo title={t('Contact KhordQuiz')} />
            <PageHeader title={t('Contact KhordQuiz')}>
                {t('Questions, feedback or a problem to report? Email us or use the contact form.')}{' '}
                <a href="/#faqs" className="font-medium text-brand hover:underline">
                    {t('FAQs')}
                </a>
            </PageHeader>
            <ContactSection />
        </SiteLayout>
    );
}
