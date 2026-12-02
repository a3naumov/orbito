import * as React from 'react';
import type { CustomComponents } from 'react-day-picker';
import { cn } from 'cn';

export function CalendarRoot({
    className,
    rootRef,
    ...props
}: React.ComponentProps<CustomComponents['Root']>) {
    return <div data-slot="calendar" ref={rootRef} className={cn(className)} {...props} />;
}
