import { Link } from 'react-router';
import { Orbit } from 'lucide-react';

type BrandProps = { inverted?: boolean } & (
    | { to: string; href?: never }
    | { href: string; to?: never }
);

export function Brand({ to, href, inverted = false }: BrandProps) {
    const appearance = {
        className: `brand${inverted ? ' brand-inverted' : ''}`,
        'aria-label': 'Orbito home',
    };
    const content = (
        <>
            <span className="brand-icon">
                <Orbit aria-hidden="true" />
            </span>
            <span>orbito</span>
        </>
    );

    return href === undefined ? (
        <Link to={to} {...appearance}>
            {content}
        </Link>
    ) : (
        <a href={href} {...appearance}>
            {content}
        </a>
    );
}
