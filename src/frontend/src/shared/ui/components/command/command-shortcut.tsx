'use client';
import * as React from 'react';
import { cn } from 'cn';

export function CommandShortcut({ className, ...props }: React.ComponentProps<'span'>) {
    return (
        <span
            data-slot="command-shortcut"
            className={cn(
                'ml-auto text-xs tracking-widest text-muted-foreground group-data-selected/command-item:text-foreground',
                className,
            )}
            {...props}
        />
    );
}
