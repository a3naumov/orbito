import * as React from 'react';
import { Dialog as SheetPrimitive } from 'radix-ui';
import { cn } from 'cn';

export function SheetDescription({
    className,
    ...props
}: React.ComponentProps<typeof SheetPrimitive.Description>) {
    return (
        <SheetPrimitive.Description
            data-slot="sheet-description"
            className={cn('text-sm text-muted-foreground', className)}
            {...props}
        />
    );
}
