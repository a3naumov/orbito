import type { ComponentProps } from 'react';
import { CircleAlert } from 'lucide-react';
import { Input, Label } from '@/shared/ui';
import './styles.css';

export function AuthField({
    label,
    id,
    error,
    ...inputProps
}: ComponentProps<typeof Input> & {
    label: string;
    id: string;
    error?: string | undefined;
}) {
    const errorId = `${id}-error`;

    return (
        <div className="form-field">
            <Label htmlFor={id}>{label}</Label>
            <Input
                {...inputProps}
                id={id}
                aria-invalid={error ? true : undefined}
                aria-describedby={error ? errorId : undefined}
            />
            {error && (
                <p className="field-error" id={errorId} role="alert">
                    <CircleAlert aria-hidden="true" />
                    <span>{error}</span>
                </p>
            )}
        </div>
    );
}
