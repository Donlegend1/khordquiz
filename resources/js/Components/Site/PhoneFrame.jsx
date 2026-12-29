// iPhone-style frame around an app screenshot. Size it via className (width); imageSize is the
// file's own width and height, which keeps the page from jumping while it loads.
export default function PhoneFrame({ src, alt, children, className = '', compact = false, loading = 'lazy', imageSize = [589, 1280] }) {
    return (
        <div className={`relative ${className}`}>
            {/* Side buttons */}
            <span className="absolute -left-[3px] top-[9%] h-[2.5%] w-[3px] rounded-l bg-gray-900" />
            <span className="absolute -left-[3px] top-[12.5%] h-[4.5%] w-[3px] rounded-l bg-gray-900" />
            <span className="absolute -right-[3px] top-[11%] h-[6%] w-[3px] rounded-r bg-gray-900" />

            <div
                className={
                    compact
                        ? 'rounded-[26px] bg-gray-900 p-[4px] shadow-[0_16px_40px_-12px_rgba(17,24,39,0.35)]'
                        : 'rounded-[44px] bg-gray-900 p-[7px] shadow-[0_24px_60px_-12px_rgba(17,24,39,0.35)]'
                }
            >
                {children ? <div className={`overflow-hidden bg-white ${compact ? 'rounded-[22px]' : 'rounded-[38px]'}`}>{children}</div> : <img
                    src={src}
                    alt={alt}
                    className={`block w-full ${compact ? 'rounded-[22px]' : 'rounded-[38px]'}`}
                    width={imageSize[0]}
                    height={imageSize[1]}
                    loading={loading}
                    fetchpriority={loading === 'eager' ? 'high' : undefined}
                />}
            </div>
        </div>
    );
}
