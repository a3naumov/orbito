import type { ReactNode } from 'react';
import { Link } from 'react-router';
import { ArrowUpRight } from 'lucide-react';

export function PanelLink({ to, children }: { to: string; children: ReactNode }) {
    return (
        <Link className="panel-link" to={to}>
            {children}
            <ArrowUpRight />
        </Link>
    );
}
