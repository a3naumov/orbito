import * as React from 'react';
import { Tabs as TabsPrimitive } from 'radix-ui';
import type { VariantProps } from 'class-variance-authority';
import { tabsListVariants } from './variants';
import { cn } from 'cn';

export function TabsList({
    className,
    variant = 'default',
    ...props
}: React.ComponentProps<typeof TabsPrimitive.List> & VariantProps<typeof tabsListVariants>) {
    return (
        <TabsPrimitive.List
            data-slot="tabs-list"
            data-variant={variant}
            className={cn(tabsListVariants({ variant }), className)}
            {...props}
        />
    );
}
