import { links } from './links';

export function MarketingLinks() {
    return (
        <>
            {links.map(({ label, href }) => (
                <a key={href} href={href}>
                    {label}
                </a>
            ))}
        </>
    );
}
