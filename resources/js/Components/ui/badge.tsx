import * as React from 'react';
import { cva, type VariantProps } from 'class-variance-authority';

import { cn } from '@/lib/utils';

const badgeVariants = cva(
    'inline-flex items-center rounded-full px-3 py-1 text-xs font-medium',
    {
        variants: {
            variant: {
                default: 'bg-[#f5f1df] text-[#171717]',
                active: 'bg-[#fff9df] text-[#171717] ring-1 ring-[#f4c400]',
                outline: 'bg-white text-[#6b7280] ring-1 ring-[#e0e0e0]',
            },
        },
        defaultVariants: {
            variant: 'default',
        },
    },
);

function Badge({
    className,
    variant,
    ...props
}: React.ComponentProps<'span'> & VariantProps<typeof badgeVariants>) {
    return (
        <span
            data-slot="badge"
            className={cn(badgeVariants({ variant }), className)}
            {...props}
        />
    );
}

export { Badge, badgeVariants };
