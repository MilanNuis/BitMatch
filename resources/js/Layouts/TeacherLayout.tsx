import { Link, usePage } from "@inertiajs/react";
import {
    LayoutDashboard,
    FolderKanban,
    School,
    UserCircle,
    UserRoundCog,
    Users,
} from "lucide-react";
import { PropsWithChildren, ReactNode } from "react";
import { PageProps } from "@/types";
import {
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
} from "@/Components/ui/sidebar";

type TeacherLayoutProps = PropsWithChildren<{
    title: string;
    subtitle?: string;
    actions?: ReactNode;
}>;

const navItems = [
    {
        label: "Overzicht",
        href: "teacher.overview",
        icon: LayoutDashboard,
        match: "teacher.overview",
    },
    {
        label: "Projectweken",
        href: "teacher.project-weeks.index",
        icon: FolderKanban,
        match: "teacher.project-weeks.*",
    },
    {
        label: "Klassen",
        href: "teacher.classes.index",
        icon: School,
        match: "teacher.classes.*",
    },
    {
        label: "Studenten",
        href: "teacher.students.index",
        icon: Users,
        match: "teacher.students.*",
    },
    {
        label: "Docenten",
        href: "teacher.teachers.index",
        icon: UserRoundCog,
        match: "teacher.teachers.*",
    },
];

export default function TeacherLayout({
    title,
    subtitle,
    actions,
    children,
}: TeacherLayoutProps) {
    const { auth } = usePage<PageProps>().props;

    return (
        <div className="min-h-screen bg-background">
            <SidebarProvider defaultOpen>
                <div className="flex min-h-screen w-full">
                    <Sidebar className="border-r border-border">
                        <SidebarHeader>
                            <Link
                                href={route("teacher.overview")}
                                className="block text-xl font-bold text-[#171717]"
                            >
                                <span className="text-[#f4c400]">Bit</span>Match
                            </Link>
                        </SidebarHeader>
                        <SidebarContent>
                            <SidebarGroup>
                                <SidebarGroupLabel>Navigatie</SidebarGroupLabel>
                                <SidebarMenu>
                                    {navItems.map((item) => {
                                        const Icon = item.icon;
                                        const active = route().current(
                                            item.match,
                                        );
                                        return (
                                            <SidebarMenuItem key={item.href}>
                                                <SidebarMenuButton
                                                    asChild
                                                    isActive={active}
                                                >
                                                    <Link
                                                        href={route(item.href)}
                                                    >
                                                        <Icon className="h-4 w-4" />
                                                        {item.label}
                                                    </Link>
                                                </SidebarMenuButton>
                                            </SidebarMenuItem>
                                        );
                                    })}
                                </SidebarMenu>
                            </SidebarGroup>
                        </SidebarContent>
                    </Sidebar>

                    <SidebarInset>
                        <div className="p-6">
                            <div className="mb-6 flex flex-wrap items-center justify-between gap-3 border-b border-border pb-4">
                                <div>
                                    <p className="text-xs uppercase tracking-wide text-muted-foreground">
                                        Docentenpaneel
                                    </p>
                                    <h1 className="text-2xl font-bold text-foreground">
                                        {title}
                                    </h1>
                                    {subtitle && (
                                        <p className="text-sm text-muted-foreground">
                                            {subtitle}
                                        </p>
                                    )}
                                </div>
                                <div className="flex items-center gap-2 text-sm text-muted-foreground">
                                    <SidebarTrigger className="hidden md:inline-flex" />
                                    <UserCircle className="h-4 w-4" />
                                    {auth.user.name}
                                </div>
                            </div>
                            {actions && <div className="mb-4">{actions}</div>}
                            {children}
                        </div>
                    </SidebarInset>
                </div>
            </SidebarProvider>
        </div>
    );
}
