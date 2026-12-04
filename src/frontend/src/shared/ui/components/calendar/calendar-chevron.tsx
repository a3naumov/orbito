import * as React from 'react';
import type { CustomComponents } from 'react-day-picker';
import { ChevronLeftIcon, ChevronRightIcon, ChevronDownIcon } from 'lucide-react';
import { cn } from 'cn';

export function CalendarChevron({
    className,
    orientation,
    ...props
}: React.ComponentProps<CustomComponents['Chevron']>) {
    const Icon =
        orientation === 'left'
            ? ChevronLeftIcon
            : orientation === 'right'
              ? ChevronRightIcon
              : ChevronDownIcon;

    return <Icon className={cn('size-4', className)} {...props} />;
}
