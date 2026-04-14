import * as React from 'react';
import { Slot } from '@radix-ui/react-slot';
import { cva, type VariantProps } from 'class-variance-authority';
import { cn } from '@/lib/utils';

const SidebarContext = React.createContext<{ open: boolean; setOpen: (open: boolean) => void } | null>(null);

function useSidebar() {
    const context = React.useContext(SidebarContext);
    if (!context) {
        throw new Error('useSidebar must be used within SidebarProvider');
    }
    return context;
}

function SidebarProvider({ defaultOpen = true, children }: React.PropsWithChildren<{ defaultOpen?: boolean }>) {
    const [open, setOpen] = React.useState(defaultOpen);

    return <SidebarContext.Provider value={{ open, setOpen }}>{children}</SidebarContext.Provider>;
}

function Sidebar({ className, children }: React.ComponentProps<'aside'>) {
    const { open } = useSidebar();

    return (
        <aside
            className={cn(
                'hidden md:block',
                open ? 'w-64' : 'w-20',
                'shrink-0 transition-[width] duration-200',
                className,
            )}
        >
            <div className="h-full rounded-2xl border border-[#e5e5e5] bg-white p-3">{children}</div>
        </aside>
    );
}

function SidebarInset({ className, ...props }: React.ComponentProps<'main'>) {
    return <main className={cn('min-w-0 flex-1', className)} {...props} />;
}

function SidebarHeader({ className, ...props }: React.ComponentProps<'div'>) {
    return <div className={cn('mb-4', className)} {...props} />;
}

function SidebarContent({ className, ...props }: React.ComponentProps<'div'>) {
    return <div className={cn('space-y-4', className)} {...props} />;
}

function SidebarGroup({ className, ...props }: React.ComponentProps<'section'>) {
    return <section className={cn('space-y-1', className)} {...props} />;
}

function SidebarGroupLabel({ className, ...props }: React.ComponentProps<'p'>) {
    return (
        <p
            className={cn('px-2 text-xs font-medium uppercase tracking-wide text-[#6b7280]', className)}
            {...props}
        />
    );
}

function SidebarMenu({ className, ...props }: React.ComponentProps<'ul'>) {
    return <ul className={cn('space-y-1', className)} {...props} />;
}

function SidebarMenuItem({ className, ...props }: React.ComponentProps<'li'>) {
    return <li className={cn(className)} {...props} />;
}

const sidebarMenuButtonVariants = cva(
    'flex w-full items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium transition',
    {
        variants: {
            isActive: {
                true: 'bg-[#f8f0c8] text-[#6f5a00]',
                false: 'text-[#444] hover:bg-[#f3f3f3]',
            },
        },
        defaultVariants: {
            isActive: false,
        },
    },
);

function SidebarMenuButton({
    className,
    asChild = false,
    isActive,
    ...props
}: React.ComponentProps<'button'> &
    VariantProps<typeof sidebarMenuButtonVariants> & {
        asChild?: boolean;
    }) {
    const Comp = asChild ? Slot : 'button';

    return <Comp className={cn(sidebarMenuButtonVariants({ isActive }), className)} {...props} />;
}

function SidebarTrigger({ className, ...props }: React.ComponentProps<'button'>) {
    const { open, setOpen } = useSidebar();
    return (
        <button
            type="button"
            className={cn(
                'inline-flex h-9 w-9 items-center justify-center rounded-lg border border-[#e5e5e5] text-[#6b7280] hover:bg-[#f7f7f7]',
                className,
            )}
            onClick={() => setOpen(!open)}
            {...props}
        >
            {open ? '«' : '»'}
        </button>
    );
}

export {
    Sidebar,
    SidebarContent,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarInset,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarProvider,
    SidebarTrigger,
};
