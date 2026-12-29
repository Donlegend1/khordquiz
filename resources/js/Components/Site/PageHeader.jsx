import Breadcrumbs from '@/Components/Site/Breadcrumbs';

export default function PageHeader({ title, children }) {
    return (
        <div className="bg-gradient-to-b from-[#F3F6FB] to-white">
            <div className="mx-auto max-w-7xl px-6 pb-10 pt-14 lg:px-[100px] lg:pt-20">
                <Breadcrumbs current={title} />
                <h1 className="mt-6 text-4xl font-bold tracking-tight text-neutral-900 sm:text-5xl">{title}</h1>
                {children && <p className="mt-4 max-w-2xl text-base leading-relaxed text-neutral-700 lg:text-[17px]">{children}</p>}
            </div>
        </div>
    );
}
