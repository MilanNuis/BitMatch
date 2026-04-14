import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout";
import { Card, CardContent } from "@/Components/ui/card";
import { Head, usePage } from "@inertiajs/react";
import { Link } from "@inertiajs/react";
import { Book, CalendarDays, ChevronRight, Zap } from "lucide-react";

type ProjectWeek = {
    id: number;
    name: string;
    description: string;
    client_name: string;
    start_date: string;
    end_date: string;
};

export default function Dashboard({
    projectWeeks,
}: {
    projectWeeks: ProjectWeek[];
}) {
    const { auth } = usePage().props;
    return (
        <AuthenticatedLayout>
            <Head title="Dashboard" />

            <div className="py-12">
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8">
                    <div className="space-y-4">
                        <h2 className="text-2xl font-semibold leading-tight text-gray-800">
                            Hoi {auth.user.name} 👋!
                        </h2>
                        <p className="text-base text-[#6b7280]">
                            Hier zie je een overzicht van alle gepubliceerde
                            projectweken.
                        </p>
                    </div>
                    <div className="grid gap-4 mt-8">
                        {projectWeeks.length === 0 ? (
                            <Card>
                                <CardContent className="p-6 text-sm text-[#6b7280]">
                                    Er zijn nog geen gepubliceerde projectweken
                                    beschikbaar.
                                </CardContent>
                            </Card>
                        ) : (
                            projectWeeks.map((week, index) => (
                                <Link
                                    key={week.id}
                                    href={route("project-weeks.show", week.id)}
                                    className="block"
                                >
                                    <Card className="rounded-2xl border border-[#e5e5e5] bg-[#fafafa] transition hover:bg-white">
                                        <CardContent className="flex items-center justify-between gap-4 p-5 md:p-6">
                                            <div className="flex min-w-0 items-center gap-4">
                                                <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#f3efe2] text-2xl font-semibold text-[#171717]">
                                                    <Book className="h-6 w-6" />
                                                </div>

                                                <div className="min-w-0">
                                                    <div className="flex items-center gap-3">
                                                        <h3 className="truncate text-3xl font-semibold text-[#171717]">
                                                            {week.name}
                                                        </h3>
                                                    </div>

                                                    <div className="mt-1 flex flex-wrap items-center gap-2 text-sm text-[#6b7280]">
                                                        <CalendarDays className="h-4 w-4" />
                                                        <span>
                                                            {new Date(
                                                                week.start_date,
                                                            ).toLocaleDateString(
                                                                "nl-NL",
                                                            )}{" "}
                                                            -{" "}
                                                            {new Date(
                                                                week.end_date,
                                                            ).toLocaleDateString(
                                                                "nl-NL",
                                                            )}
                                                        </span>
                                                        <span className="text-[#bcbcbc]">
                                                            •
                                                        </span>
                                                        <span>
                                                            {week.client_name}
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>

                                            <ChevronRight className="h-5 w-5 shrink-0 text-[#8a8a8a]" />
                                        </CardContent>
                                    </Card>
                                </Link>
                            ))
                        )}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
