import type { ReactNode } from 'react';

export function PageHeader({
    title,
    description,
    action,
    eyebrow,
}: {
    title: string;
    description?: string;
    action?: ReactNode;
    eyebrow?: ReactNode;
}) {
    return (
        <header className="page-heading">
            <div>
                {eyebrow && <div className="page-eyebrow">{eyebrow}</div>}
                <h1>{title}</h1>
                {description && <p>{description}</p>}
            </div>
            {action}
        </header>
    );
}
