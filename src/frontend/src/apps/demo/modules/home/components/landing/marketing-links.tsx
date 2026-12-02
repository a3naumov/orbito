import { Link } from 'react-router';
import { links } from './links';

export function MarketingLinks() {
    return (
        <>
            {links.map(({ label, href }) => (
                <Link key={href} to={href}>
                    {label}
                </Link>
            ))}
        </>
    );
}
