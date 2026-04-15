import { Button } from "@/Components/ui/button";
import { Card, CardContent } from "@/Components/ui/card";
import { Input } from "@/Components/ui/input";
import { Select } from "@/Components/ui/select";
import { Textarea } from "@/Components/ui/textarea";
import TeacherLayout from "@/Layouts/TeacherLayout";
import { Head, Link, router, useForm } from "@inertiajs/react";
import { CalendarDays, GraduationCap, ListChecks, Users } from "lucide-react";
import { FormEventHandler } from "react";
import { toast } from "sonner";

type ProjectWeek = {
    id: number;
    name: string;
    client_name: string;
    start_date: string;
    end_date: string;
    is_published: boolean;
    published_at: string | null;
    assignments_count: number;
    published_groups_count: number;
};

export default function TeacherProjectWeeksIndex({
    projectWeeks,
    metrics,
}: {
    projectWeeks: ProjectWeek[];
    metrics: {
        project_weeks: number;
        assignments: number;
        groups: number;
        students: number;
    };
}) {
    const { data, setData, processing, errors, reset } = useForm({
        name: "",
        description: "",
        client_name: "",
        start_date: "",
        end_date: "",
        grouping_mode: "teacher_managed",
        self_group_max_students: "",
    });

    const submitWithTransform: FormEventHandler = (event) => {
        event.preventDefault();
        router.post(route("teacher.project-weeks.store"), {
            ...data,
            self_group_max_students: data.self_group_max_students
                ? Number(data.self_group_max_students)
                : null,
        }, {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                setData("grouping_mode", "teacher_managed");
                toast.success("Projectweek aangemaakt.");
            },
            onError: () => toast.error("Projectweek aanmaken mislukt."),
        });
    };

    const deleteProjectWeek = (weekId: number, weekName: string) => {
        if (
            !window.confirm(
                `Weet je zeker dat je "${weekName}" wilt verwijderen?`,
            )
        ) {
            return;
        }

        router.delete(route("teacher.project-weeks.destroy", weekId), {
            preserveScroll: true,
            onSuccess: () => toast.success("Projectweek verwijderd."),
            onError: () => toast.error("Projectweek verwijderen mislukt."),
        });
    };

    return (
        <TeacherLayout
            title="Projectweken"
            subtitle="Maak en beheer projectweken en ga door naar groepsbeheer per week."
        >
            <Head title="Docentenpaneel" />
            <div className="space-y-6">
                {metrics.students === 0 && (
                    <div className="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                        Er zijn nog geen studenten beschikbaar. Laat studenten
                        eerst onboarding afronden.
                    </div>
                )}
                <div className="grid gap-4 md:grid-cols-4">
                    <Card>
                        <CardContent className="flex items-center gap-3 p-4">
                            <CalendarDays className="h-4 w-4 text-[#f4c400]" />
                            <div>
                                <p className="text-2xl font-semibold">
                                    {metrics.project_weeks}
                                </p>
                                <p className="text-sm text-[#6b7280]">
                                    Projectweken
                                </p>
                            </div>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent className="flex items-center gap-3 p-4">
                            <ListChecks className="h-4 w-4 text-[#f4c400]" />
                            <div>
                                <p className="text-2xl font-semibold">
                                    {metrics.assignments}
                                </p>
                                <p className="text-sm text-[#6b7280]">
                                    Opdrachten
                                </p>
                            </div>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent className="flex items-center gap-3 p-4">
                            <Users className="h-4 w-4 text-[#f4c400]" />
                            <div>
                                <p className="text-2xl font-semibold">
                                    {metrics.groups}
                                </p>
                                <p className="text-sm text-[#6b7280]">
                                    Groepjes
                                </p>
                            </div>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent className="flex items-center gap-3 p-4">
                            <GraduationCap className="h-4 w-4 text-[#f4c400]" />
                            <div>
                                <p className="text-2xl font-semibold">
                                    {metrics.students}
                                </p>
                                <p className="text-sm text-[#6b7280]">
                                    Studenten
                                </p>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <div className="flex flex-wrap items-center justify-between gap-4">
                    <h3 className="text-3xl font-bold text-[#171717]">
                        Projectweken
                    </h3>
                    <Button className="bg-[#f4c400] text-[#171717] hover:bg-[#e8b800]">
                        + Nieuwe projectweek
                    </Button>
                </div>

                <Card>
                    <CardContent className="space-y-4 p-6">
                        <h3 className="text-lg font-semibold">
                            Projectweek aanmaken
                        </h3>
                        <form
                            onSubmit={submitWithTransform}
                            className="grid gap-3 md:grid-cols-2"
                        >
                            <Input
                                placeholder="Naam"
                                value={data.name}
                                onChange={(e) =>
                                    setData("name", e.target.value)
                                }
                            />
                            <Input
                                placeholder="Klant"
                                value={data.client_name}
                                onChange={(e) =>
                                    setData("client_name", e.target.value)
                                }
                            />
                            <Textarea
                                placeholder="Beschrijving"
                                value={data.description}
                                onChange={(e) =>
                                    setData("description", e.target.value)
                                }
                            />
                            <Input
                                type="date"
                                className="rounded border px-3 py-2"
                                value={data.start_date}
                                onChange={(e) =>
                                    setData("start_date", e.target.value)
                                }
                            />
                            <Input
                                type="date"
                                className="rounded border px-3 py-2"
                                value={data.end_date}
                                onChange={(e) =>
                                    setData("end_date", e.target.value)
                                }
                            />
                            <Select
                                value={data.grouping_mode}
                                onChange={(e) =>
                                    setData(
                                        "grouping_mode",
                                        e.target.value as "teacher_managed" | "student_self_service",
                                    )
                                }
                            >
                                <option value="teacher_managed">
                                    Docent maakt groepjes
                                </option>
                                <option value="student_self_service">
                                    Studenten maken zelf groepjes
                                </option>
                            </Select>
                            {data.grouping_mode === "student_self_service" && (
                                <Input
                                    type="number"
                                    min={1}
                                    max={100}
                                    placeholder="Max studenten per self-service groep (optioneel)"
                                    value={data.self_group_max_students}
                                    onChange={(e) =>
                                        setData("self_group_max_students", e.target.value)
                                    }
                                />
                            )}
                            <div className="md:col-span-2">
                                <p className="text-sm text-red-600">
                                    {errors.name ??
                                        errors.description ??
                                        errors.client_name ??
                                        errors.start_date ??
                                        errors.end_date ??
                                        errors.grouping_mode ??
                                        errors.self_group_max_students}
                                </p>
                            </div>
                            <div className="md:col-span-2">
                                <Button disabled={processing}>
                                    Projectweek opslaan
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <div className="grid gap-4">
                    {projectWeeks.length === 0 && (
                        <Card>
                            <CardContent className="p-5 text-sm text-[#6b7280]">
                                Er zijn nog geen projectweken. Gebruik
                                “Projectweek aanmaken” om te starten.
                            </CardContent>
                        </Card>
                    )}
                    {projectWeeks.map((week) => (
                        <Card
                            key={week.id}
                            className="rounded-2xl border border-[#e5e5e5]"
                        >
                            <CardContent className="flex items-center justify-between gap-4 p-6">
                                <div className="flex items-center gap-4">
                                    <div className="flex h-9 w-9 items-center justify-center rounded-lg bg-[#f3efe2] text-xl font-semibold text-[#d4a800]">
                                        {week.id}
                                    </div>
                                    <div>
                                        <p className="text-2xl font-semibold">
                                            {week.name}
                                        </p>
                                        <p className="text-sm text-gray-600">
                                            {week.start_date} - {week.end_date}
                                        </p>
                                        <p className="text-sm text-[#6b7280]">
                                            {week.assignments_count} opdrachten
                                            - {week.published_groups_count}{" "}
                                            groepen
                                        </p>
                                    </div>
                                </div>
                                <div className="flex items-center gap-2">
                                    <span
                                        className={`rounded-full px-3 py-1 text-xs font-medium ${week.is_published ? "bg-[#f8f0c8] text-[#6f5a00]" : "bg-[#ececf1] text-[#555]"}`}
                                    >
                                        {week.is_published ? "active" : "open"}
                                    </span>
                                    <Button asChild variant="outline">
                                        <Link
                                            href={route(
                                                "teacher.project-weeks.show",
                                                week.id,
                                            )}
                                        >
                                            Beheren
                                        </Link>
                                    </Button>
                                    <Button
                                        variant="outline"
                                        onClick={() =>
                                            deleteProjectWeek(
                                                week.id,
                                                week.name,
                                            )
                                        }
                                    >
                                        Verwijderen
                                    </Button>
                                </div>
                            </CardContent>
                        </Card>
                    ))}
                </div>
            </div>
        </TeacherLayout>
    );
}
