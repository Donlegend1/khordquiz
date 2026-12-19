import AudioLibrary from '@/Components/Site/AudioLibrary';
import Contact from '@/Components/Site/Contact';
import AllInOne from '@/Components/Site/AllInOne';
import Categories from '@/Components/Site/Categories';
import Faqs from '@/Components/Site/Faqs';
import FinalCta from '@/Components/Site/FinalCta';
import Features from '@/Components/Site/Features';
import Hero from '@/Components/Site/Hero';
import HowItWorks from '@/Components/Site/HowItWorks';
import Pricing from '@/Components/Site/Pricing';
import StoreBadges from '@/Components/Site/StoreBadges';
import SiteLayout from '@/Layouts/SiteLayout';
import { useTrans } from '@/lib/i18n';
import { Head } from '@inertiajs/react';

export default function Welcome({ catalog, appsAvailable, signupsOpen }) {
    const t = useTrans();

    return (
        <SiteLayout>
            <Head title={t('Welcome')} />
            <Hero />
            <Features />
            <AudioLibrary />
            <HowItWorks />
            <Categories catalog={catalog} />
            <AllInOne />
            <StoreBadges available={appsAvailable} />
            <Pricing signupsOpen={signupsOpen} />
            <Faqs />
            <Contact />
            <FinalCta />
        </SiteLayout>
    );
}
