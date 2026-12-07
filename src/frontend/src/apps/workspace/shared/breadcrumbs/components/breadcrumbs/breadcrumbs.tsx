import { ChevronRight } from 'lucide-react';
import { Link, matchRoutes, useLocation } from 'react-router';
import type { BreadcrumbRoute } from '../../contracts';
import './styles.css';

export function Breadcrumbs({ routes }: { routes: BreadcrumbRoute[] }) {
    const location = useLocation();
    const match = matchRoutes(routes, location)?.at(-1);

    if (!match) {
        return null;
    }

    const { items, size } = match.route;
    const crumbs = typeof items === 'function' ? items({ location, params: match.params }) : items;

    if (crumbs.length === 0) {
        return null;
    }

    return (
        <nav className="workspace-breadcrumbs" aria-label="Breadcrumb" data-size={size}>
            <ol>
                {crumbs.map(({ label, to, replace }, index) => {
                    const current = index === crumbs.length - 1;

                    return (
                        <li key={index}>
                            {index > 0 && <ChevronRight aria-hidden="true" />}
                            {!current && to !== undefined ? (
                                <Link to={to} replace={replace ?? false}>
                                    {label}
                                </Link>
                            ) : (
                                <span aria-current={current ? 'page' : undefined}>{label}</span>
                            )}
                        </li>
                    );
                })}
            </ol>
        </nav>
    );
}
