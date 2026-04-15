import InputError from "@/Components/InputError";
import { Badge } from "@/Components/ui/badge";
import { Button } from "@/Components/ui/button";
import { Card, CardContent } from "@/Components/ui/card";
import { Input } from "@/Components/ui/input";
import { Select } from "@/Components/ui/select";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout";
import { PageProps } from "@/types";
import { Head, Link, router, useForm, usePage } from "@inertiajs/react";
import { CalendarDays, UsersRound } from "lucide-react";
import { FormEventHandler } from "react";

type Assignment = {
    id: number;
    name: string;
    description: string;
    contact_person: string | null;
    max_students: number;
    attachments: Attachment[];
    preference_count: number;
};

type Attachment = {
    name: string;
    url: string;
};

type PublishedGroup = {
    id: number;
    name: string;
    assignment_id: number | null;
    assignment_name: string | null;
    capacity: number;
    created_by_user_id: number | null;
    created_by_name: string | null;
    can_manage: boolean;
    members: Array<{
        id: number;
        name: string | null;
        email: string | null;
        developer_type: string | null;
    }>;
};

type ProjectWeek = {
    id: number;
    name: string;
    description: string;
    client_name: string;
    start_date: string;
    end_date: string;
    attachments: Attachment[];
    assignments: Assignment[];
    grouping_mode: "teacher_managed" | "student_self_service";
    self_group_max_students: number | null;
    published_groups: PublishedGroup[];
};

export default function Show({
    projectWeek,
    userPreferences,
}: {
    projectWeek: ProjectWeek;
    userPreferences: { first: number | null; second: number | null };
}) {
    const page = usePage<PageProps<{ flash?: { status?: string } }>>();
    const auth = page.props.auth;
    const isSelfServiceMode = projectWeek.grouping_mode === "student_self_service";
    const ownGroupId = projectWeek.published_groups.find((group) =>
        group.members.some((member) => member.email === auth.user?.email),
    )?.id;
    const { data, setData, processing, errors } = useForm({
        first_preference: userPreferences.first ? String(userPreferences.first) : "",
        second_preference: userPreferences.second ? String(userPreferences.second) : "",
    });
    const createGroupForm = useForm({
        project_assignment_id: "",
        name: "",
    });

    const submitPreferences: FormEventHandler = (event) => {
        event.preventDefault();
        const preferences: Array<{ rank: number; project_assignment_id: number }> = [];
        if (data.first_preference) {
            preferences.push({ rank: 1, project_assignment_id: Number(data.first_preference) });
        }
        if (data.second_preference) {
            preferences.push({ rank: 2, project_assignment_id: Number(data.second_preference) });
        }

        router.post(route("project-weeks.preferences.store", projectWeek.id), { preferences });
    };

    const submitCreateGroup: FormEventHandler = (event) => {
        event.preventDefault();
        createGroupForm.transform((formData) => ({
            ...formData,
            project_assignment_id: Number(formData.project_assignment_id),
        }));
        createGroupForm.post(route("project-weeks.groups.store", projectWeek.id), {
            preserveScroll: true,
            onSuccess: () => createGroupForm.reset("name", "project_assignment_id"),
        });
    };

    const joinGroup = (groupId: number) => {
        router.post(route("project-weeks.groups.join", { projectWeek: projectWeek.id, group: groupId }), {}, {
            preserveScroll: true,
        });
    };
    const removeMember = (groupId: number, memberId: number, memberName: string | null) => {
        if (!window.confirm(`Weet je zeker dat je ${memberName ?? "deze student"} uit het groepje wilt verwijderen?`)) {
            return;
        }
        router.delete(route("project-weeks.groups.members.destroy", {
            projectWeek: projectWeek.id,
            group: groupId,
            member: memberId,
        }), { preserveScroll: true });
    };
    const deleteGroup = (groupId: number, groupName: string) => {
        if (!window.confirm(`Weet je zeker dat je groep "${groupName}" wilt verwijderen?`)) {
            return;
        }
        router.delete(route("project-weeks.groups.destroy", {
            projectWeek: projectWeek.id,
            group: groupId,
        }), { preserveScroll: true });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {projectWeek.name}
                </h2>
            }
        >
            <Head title={projectWeek.name} />

            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <Card>
                        <CardContent className="space-y-4 p-6 md:p-8">
                            <div className="flex items-center gap-3 text-sm font-semibold text-[#171717]">
                                <span aria-hidden="true">←</span>
                                <span>{projectWeek.name}</span>
                            </div>
                            <div className="flex items-center gap-2 text-sm text-[#6b7280]">
                                <CalendarDays className="h-4 w-4" />
                                <span>{projectWeek.start_date} - {projectWeek.end_date}</span>
                            </div>
                            <p className="text-base text-[#6b7280]">{projectWeek.description}</p>
                            <div className="flex items-center gap-3">
                                <Badge variant="outline">{projectWeek.client_name}</Badge>
                                <span className="text-sm text-[#6b7280]">
                                    {isSelfServiceMode
                                        ? "Studenten maken in deze projectweek zelf groepjes."
                                        : "De docent publiceert de groepsindeling later."}
                                </span>
                            </div>
                            {page.props.flash?.status && (
                                <div className="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                                    {page.props.flash.status}
                                </div>
                            )}
                            {projectWeek.attachments.length > 0 && (
                                <div>
                                    <h3 className="mb-2 text-sm font-semibold uppercase tracking-wide text-[#171717]">Weekbestanden</h3>
                                    <div className="flex flex-wrap gap-2">
                                        {projectWeek.attachments.map((attachment) => (
                                            <a
                                                key={attachment.url}
                                                href={attachment.url}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="inline-flex rounded-lg border border-[#d8d8d8] px-3 py-1.5 text-sm text-[#171717] hover:bg-[#f7f7f7]"
                                            >
                                                {attachment.name}
                                            </a>
                                        ))}
                                    </div>
                                </div>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardContent className="space-y-4 p-6 md:p-8">
                            <div>
                                <h3 className="text-3xl font-bold text-[#171717]">Opdrachten</h3>
                                <p className="mt-1 text-sm text-[#6b7280]">
                                    {isSelfServiceMode
                                        ? "Bekijk opdrachten en bestaande groepjes per opdracht."
                                        : "Kies optioneel je voorkeur 1 en 2."}
                                </p>
                            </div>
                            <div className="space-y-3">
                                {projectWeek.assignments.map((assignment) => (
                                    <div key={assignment.id} className="rounded-2xl border border-[#e5e5e5] bg-white p-5">
                                        <div className="flex items-start justify-between gap-3">
                                            <div>
                                                <p className="text-2xl font-semibold text-[#171717]">{assignment.name}</p>
                                                {assignment.contact_person && (
                                                    <p className="mt-1 text-sm text-[#6b7280]">Contactpersoon: {assignment.contact_person}</p>
                                                )}
                                                <p className="mt-1 text-sm text-[#6b7280]">{assignment.description}</p>
                                            </div>
                                        </div>
                                        {assignment.attachments.length > 0 && (
                                            <div className="mt-4">
                                                <h4 className="mb-2 text-xs font-semibold uppercase tracking-wide text-[#6b7280]">Bestanden downloaden</h4>
                                                <div className="flex flex-wrap gap-2">
                                                    {assignment.attachments.map((attachment) => (
                                                        <a
                                                            key={`${assignment.id}-${attachment.url}`}
                                                            href={attachment.url}
                                                            download
                                                            className="inline-flex rounded-lg border border-[#d8d8d8] px-3 py-1.5 text-sm text-[#171717] hover:bg-[#f7f7f7]"
                                                        >
                                                            Download {attachment.name}
                                                        </a>
                                                    ))}
                                                </div>
                                            </div>
                                        )}
                                        <p className="mt-4 text-sm font-medium text-[#6b7280]">
                                            {assignment.preference_count} student(en) hebben hier voorkeur voor gekozen.
                                        </p>
                                    </div>
                                ))}
                            </div>

                            {!isSelfServiceMode && (
                                <form onSubmit={submitPreferences} className="space-y-4">
                                    <div className="grid gap-4 md:grid-cols-2">
                                        <div>
                                            <label htmlFor="first_preference" className="mb-1 block text-sm font-medium text-[#171717]">
                                                Voorkeur 1 (optioneel)
                                            </label>
                                            <select
                                                id="first_preference"
                                                className="h-11 w-full rounded-xl border border-[#d9d9d9] px-3 text-sm"
                                                value={data.first_preference}
                                                onChange={(event) => setData("first_preference", event.target.value)}
                                            >
                                                <option value="">Geen voorkeur</option>
                                                {projectWeek.assignments.map((assignment) => (
                                                    <option key={assignment.id} value={assignment.id}>
                                                        {assignment.name}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                        <div>
                                            <label htmlFor="second_preference" className="mb-1 block text-sm font-medium text-[#171717]">
                                                Voorkeur 2 (optioneel)
                                            </label>
                                            <select
                                                id="second_preference"
                                                className="h-11 w-full rounded-xl border border-[#d9d9d9] px-3 text-sm"
                                                value={data.second_preference}
                                                onChange={(event) => setData("second_preference", event.target.value)}
                                            >
                                                <option value="">Geen voorkeur</option>
                                                {projectWeek.assignments.map((assignment) => (
                                                    <option key={assignment.id} value={assignment.id}>
                                                        {assignment.name}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                    </div>
                                    <InputError
                                        className="mt-2"
                                        message={(errors as Record<string, string>).preferences ?? errors.first_preference ?? errors.second_preference}
                                    />
                                    <div className="flex items-center gap-3">
                                        <Button disabled={processing}>Voorkeuren opslaan</Button>
                                        <Button variant="outline" asChild>
                                            <Link href={route("dashboard")}>Terug naar projectweken</Link>
                                        </Button>
                                    </div>
                                </form>
                            )}
                            {isSelfServiceMode && (
                                <form onSubmit={submitCreateGroup} className="space-y-3 rounded-2xl border border-[#e5e5e5] p-4">
                                    <h4 className="text-lg font-semibold text-[#171717]">Nieuw groepje maken</h4>
                                    <div className="grid gap-3 md:grid-cols-2">
                                        <Select
                                            value={createGroupForm.data.project_assignment_id}
                                            onChange={(event) => createGroupForm.setData("project_assignment_id", event.target.value)}
                                        >
                                            <option value="">Kies opdracht</option>
                                            {projectWeek.assignments.map((assignment) => (
                                                <option key={assignment.id} value={assignment.id}>
                                                    {assignment.name}
                                                </option>
                                            ))}
                                        </Select>
                                        <Input
                                            placeholder="Groepsnaam"
                                            value={createGroupForm.data.name}
                                            onChange={(event) => createGroupForm.setData("name", event.target.value)}
                                        />
                                    </div>
                                    <InputError
                                        message={
                                            createGroupForm.errors.project_assignment_id ??
                                            createGroupForm.errors.name ??
                                            (createGroupForm.errors as Record<string, string>).group
                                        }
                                    />
                                    <Button
                                        disabled={
                                            createGroupForm.processing ||
                                            createGroupForm.data.project_assignment_id === "" ||
                                            createGroupForm.data.name.trim() === ""
                                        }
                                    >
                                        Groep aanmaken
                                    </Button>
                                </form>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardContent className="space-y-3 p-6 md:p-8">
                            <h3 className="text-3xl font-bold text-[#171717]">Groepsindeling</h3>
                            {projectWeek.published_groups.length === 0 ? (
                                <p className="text-sm text-[#6b7280]">
                                    Er is nog geen gepubliceerde groepsindeling beschikbaar.
                                </p>
                            ) : (
                                <div className="space-y-4">
                                    {projectWeek.published_groups.map((group) => {
                                        const isOwnGroup = group.members.some((member) => member.email === auth.user?.email);
                                        const hasRoom = group.members.length < group.capacity;
                                        return (
                                            <div
                                                key={group.id}
                                                className={`rounded-2xl border p-5 ${
                                                    isOwnGroup
                                                        ? "border-[#eadfb0] bg-[#fffdf6] shadow-[0_0_0_1px_rgba(244,196,0,0.18)]"
                                                        : "border-[#e5e5e5] bg-white"
                                                }`}
                                            >
                                                <div className="flex items-start justify-between gap-3">
                                                    <div>
                                                        <p className="text-3xl font-semibold text-[#171717]">{group.assignment_name ?? group.name}</p>
                                                        {group.assignment_name && (
                                                            <p className="mt-1 text-sm text-[#6b7280]">{group.name}</p>
                                                        )}
                                                    </div>
                                                    {isOwnGroup && (
                                                        <Badge className="rounded-full bg-[#f8f0c8] px-3 py-1 text-xs font-semibold text-[#6f5a00] hover:bg-[#f8f0c8]">
                                                            Jouw groep
                                                        </Badge>
                                                    )}
                                                </div>
                                                <div className="mt-4 flex flex-wrap gap-2">
                                                    {group.members.map((member) => (
                                                        <div
                                                            key={`${group.id}-${member.id}`}
                                                            className="inline-flex items-center gap-2 rounded-xl bg-[#eeedf3] px-3 py-2 text-sm font-medium text-[#171717]"
                                                        >
                                                            <UsersRound className="h-4 w-4 text-[#6b7280]" />
                                                            <span>
                                                                {member.name ?? "Onbekende student"}
                                                                {member.email === auth.user?.email ? " (Jij)" : ""}
                                                            </span>
                                                            {group.can_manage && (
                                                                <Button
                                                                    variant="outline"
                                                                    className="h-7 px-2 text-xs"
                                                                    onClick={() => removeMember(group.id, member.id, member.name)}
                                                                >
                                                                    Verwijder
                                                                </Button>
                                                            )}
                                                        </div>
                                                    ))}
                                                </div>
                                                {isSelfServiceMode && (
                                                    <div className="mt-4 flex items-center gap-3 flex-wrap">
                                                        <p className="text-xs text-[#6b7280]">
                                                            {group.members.length}/{group.capacity} studenten
                                                        </p>
                                                        {group.created_by_name && (
                                                            <p className="text-xs text-[#6b7280]">
                                                                Maker: {group.created_by_name}
                                                            </p>
                                                        )}
                                                        {!isOwnGroup && ownGroupId === undefined && (
                                                            <Button onClick={() => joinGroup(group.id)} disabled={!hasRoom}>
                                                                {hasRoom ? "Join groep" : "Groep vol"}
                                                            </Button>
                                                        )}
                                                        {group.can_manage && (
                                                            <Button
                                                                variant="outline"
                                                                onClick={() => deleteGroup(group.id, group.name)}
                                                            >
                                                                Verwijder groep
                                                            </Button>
                                                        )}
                                                    </div>
                                                )}
                                            </div>
                                        );
                                    })}
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
