import type { ReactNode } from 'react';
import { Label } from '@/shared/ui';

export function Field({
    label,
    id,
    children,
    hint,
}: {
    label: string;
    id: string;
    children: ReactNode;
    hint?: string;
}) {
    return (
        <div className="form-field">
            <Label htmlFor={id}>{label}</Label>
            {children}
            {hint && <p>{hint}</p>}
        </div>
    );
}
