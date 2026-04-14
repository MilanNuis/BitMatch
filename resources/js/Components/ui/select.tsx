import * as React from 'react';
import { cn } from '@/lib/utils';

export type SelectProps = React.SelectHTMLAttributes<HTMLSelectElement>;

const Select = React.forwardRef<HTMLSelectElement, SelectProps>(({ className, children, ...props }, ref) => {
    return (
        <select
            ref={ref}
            className={cn(
                'h-11 w-full rounded-xl border border-[#d9d9d9] bg-white px-3 text-sm text-[#171717] focus:outline-none focus:ring-2 focus:ring-[#f4c400]',
                className,
            )}
            {...props}
        >
            {children}
        </select>
    );
});

Select.displayName = 'Select';

export { Select };
