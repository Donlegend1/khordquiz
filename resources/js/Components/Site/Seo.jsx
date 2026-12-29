import { useLocale } from '@/lib/i18n';
import { Head, usePage } from '@inertiajs/react';

// Title and share tags of a public page, defined in App\Support\Seo\PublicPages and already in
// the server's HTML. `title` is the translated tab title for members who don't use English.
export default function Seo({ title }) {
    const { seo } = usePage().props;
    const isEnglish = useLocale() === 'en-US';

    return (
        <Head>
            <title>{(isEnglish && seo?.title) || title || seo?.title}</title>
            {seo?.tags.map(({ element: Element, key, attributes }) => (
                <Element key={key} head-key={key} {...attributes} />
            ))}
        </Head>
    );
}
