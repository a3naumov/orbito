import type { ReactNode } from 'react';

export function PanelHeading({
    title,
    detail,
    action,
}: {
    title: string;
    detail?: ReactNode;
    action?: ReactNode;
}) {
    return (
        <div className="panel-heading">
            <h2>
                {title}
                {detail}
            </h2>
            {action}
        </div>
    );
}
