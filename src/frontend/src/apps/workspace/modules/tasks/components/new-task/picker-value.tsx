import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';

export function PickerValue({ icon: Icon, children }: { icon: LucideIcon; children: ReactNode }) {
    return (
        <span className="task-picker-value">
            <Icon aria-hidden="true" />
            <span>{children}</span>
        </span>
    );
}
