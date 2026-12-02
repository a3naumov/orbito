import * as React from 'react';
import { Avatar as AvatarPrimitive } from 'radix-ui';
import { cn } from 'cn';

export function AvatarImage({
    className,
    ...props
}: React.ComponentProps<typeof AvatarPrimitive.Image>) {
    return (
        <AvatarPrimitive.Image
            data-slot="avatar-image"
            className={cn('aspect-square size-full rounded-full object-cover', className)}
            {...props}
        />
    );
}
