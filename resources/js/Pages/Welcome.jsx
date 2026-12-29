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
import Seo from '@/Components/Site/Seo';
import SiteLayout from '@/Layouts/SiteLayout';

export default function Welcome({ catalog, plans, appsAvailable, signupsOpen }) {
    return (
        <SiteLayout>
            <Seo />
            <Hero />
            <Features />
            <AudioLibrary />
            <HowItWorks />
            <Categories catalog={catalog} />
            <AllInOne />
            <StoreBadges available={appsAvailable} />
            <Pricing plans={plans} signupsOpen={signupsOpen} />
            <Faqs />
            <Contact />
            <FinalCta />
        </SiteLayout>
    );
}
