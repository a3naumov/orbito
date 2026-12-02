import * as React from 'react';
import type { CustomComponents } from 'react-day-picker';

export function CalendarWeekNumber({
    children,
    ...props
}: React.ComponentProps<CustomComponents['WeekNumber']>) {
    return (
        <td {...props}>
            <div className="flex size-(--cell-size) items-center justify-center text-center">
                {children}
            </div>
        </td>
    );
}
