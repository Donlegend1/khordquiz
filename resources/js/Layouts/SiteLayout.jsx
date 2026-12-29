import SiteFooter from '@/Components/Site/SiteFooter';
import SiteHeader from '@/Components/Site/SiteHeader';
import { registerPublicTools } from '@/lib/webmcp';
import { useEffect } from 'react';

export default function SiteLayout({ children }) {
    useEffect(() => {
        const controller = new AbortController();
        registerPublicTools(controller.signal);
        return () => controller.abort();
    }, []);

    return (
        <div className="flex min-h-screen flex-col bg-white font-sans text-gray-900 antialiased">
            <SiteHeader />
            <main className="flex-1">{children}</main>
            <SiteFooter />
        </div>
    );
}
