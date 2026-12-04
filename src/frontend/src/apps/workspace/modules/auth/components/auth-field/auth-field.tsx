import type { ReactNode } from 'react';
import { Label } from '@/shared/ui';
import './styles.css';

export function AuthField({
    label,
    id,
    children,
}: {
    label: string;
    id: string;
    children: ReactNode;
}) {
    return (
        <div className="form-field">
            <Label htmlFor={id}>{label}</Label>
            {children}
        </div>
    );
}
