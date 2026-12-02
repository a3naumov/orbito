import { Orbit } from 'lucide-react';

export function Brand({ to, inverted = false }: { to: string; inverted?: boolean }) {
    return (
        <a
            href={to}
            className={`brand${inverted ? ' brand-inverted' : ''}`}
            aria-label="Orbito home"
        >
            <span className="brand-icon">
                <Orbit aria-hidden="true" />
            </span>
            <span>orbito</span>
        </a>
    );
}
