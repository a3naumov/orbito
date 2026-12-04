import type { MouseEventHandler } from 'react';
import { Link } from 'react-router';
import { Orbit } from 'lucide-react';

type BrandProps = {
    inverted?: boolean;
    onClick?: MouseEventHandler<HTMLAnchorElement> | undefined;
} & ({ to: string; href?: never } | { href: string; to?: never });

export function Brand({ to, href, inverted = false, onClick }: BrandProps) {
    const appearance = {
        className: `brand${inverted ? ' brand-inverted' : ''}`,
        'aria-label': 'Orbito home',
        onClick,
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
