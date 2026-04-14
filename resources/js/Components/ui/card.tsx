import * as React from 'react';

import { cn } from '@/lib/utils';

function Card({ className, ...props }: React.ComponentProps<'div'>) {
    return (
        <div
            data-slot="card"
            className={cn(
                'rounded-2xl border border-[#e7e7e7] bg-white shadow-sm',
                className,
            )}
            {...props}
        />
    );
}

function CardContent({ className, ...props }: React.ComponentProps<'div'>) {
    return <div className={cn('p-6 sm:p-10', className)} {...props} />;
}

export { Card, CardContent };
