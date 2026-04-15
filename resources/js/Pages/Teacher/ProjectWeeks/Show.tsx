import DroppableGroupColumn from '@/Components/teacher/DroppableGroupColumn';
import InputError from '@/Components/InputError';
import { Button } from '@/Components/ui/button';
import { Card, CardContent } from '@/Components/ui/card';
import { Input } from '@/Components/ui/input';
import { Select } from '@/Components/ui/select';
import { Textarea } from '@/Components/ui/textarea';
import TeacherLayout from '@/Layouts/TeacherLayout';
import { DndContext, DragEndEvent } from '@dnd-kit/core';
import { Dialog, DialogPanel, DialogTitle } from '@headlessui/react';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { FormEventHandler, useEffect, useState } from 'react';
import { toast } from 'sonner';
import { PageProps } from '@/types';

type Attachment = { name: string; url: string };
type Assignment = {
    id: number;
    name: string;
    description: string;
    contact_person: string | null;
    max_students: number;
    attachments: Attachment[];
};
type GroupMember = {
    user_id: number;
    name: string | null;
    email: string | null;
    developer_type: string | null;
    class_name?: string | null;
};
type DraftGroup = {
    id: number;
    name: string;
    project_assignment_id: number | null;
    project_assignment_name: string | null;
    max_students: number | null;
    role_counts?: {
        frontend: number;
        backend: number;
        fullstack: number;
    };
    members: GroupMember[];
};

type StudentSuggestion = {
    id: number;
    name: string;
    email: string;
    developer_type: string | null;
};
type Classroom = {
    id: number;
    name: string;
};
type SelfServiceGroup = {
    id: number;
    name: string;
    assignment_name: string | null;
    created_by_name: string | null;
    members: Array<{
        id: number;
        name: string | null;
        email: string | null;
    }>;
};

export default function TeacherProjectWeekShow({
    projectWeek,
    stats,
    students,
    classes,
    draft,
    selfServiceGroups,
}: {
    projectWeek: {
        id: number;
        name: string;
        description: string;
        client_name: string;
        start_date: string;
        end_date: string;
        is_published: boolean;
        grouping_mode: "teacher_managed" | "student_self_service";
        self_group_max_students: number | null;
        assignments: Assignment[];
    };
    stats: {
        preferences_per_assignment: { id: number; name: string; preference_count: number }[];
        students_without_preference: number;
    };
    students: Array<{ id: number; name: string; email: string; developer_type: string | null; class_id?: number | null }>;
    classes: Classroom[];
    draft: { id: number; groups: DraftGroup[] } | null;
    selfServiceGroups: SelfServiceGroup[];
}) {
    const page = usePage<PageProps<{ flash?: { warning?: string } }>>();
    const [studentQuery, setStudentQuery] = useState("");
    const [dragError, setDragError] = useState<string | null>(null);
    const [studentSuggestions, setStudentSuggestions] = useState<StudentSuggestion[]>(students);
    const [studentSearchLoading, setStudentSearchLoading] = useState(false);
    const [studentSearchTouched, setStudentSearchTouched] = useState(false);
    const [localGroups, setLocalGroups] = useState<DraftGroup[]>(draft?.groups ?? []);
    const [isCreateAssignmentOpen, setIsCreateAssignmentOpen] = useState(false);
    const [editingAssignment, setEditingAssignment] = useState<Assignment | null>(null);
    const [isGenerateDialogOpen, setIsGenerateDialogOpen] = useState(false);

    useEffect(() => {
        setLocalGroups(draft?.groups ?? []);
    }, [draft]);
    const assignmentForm = useForm({
        name: "",
        description: "",
        contact_person: "",
        max_students: "6",
        attachments: [] as File[],
    });
    const groupForm = useForm({
        name: "",
        project_assignment_id: "",
    });
    const editAssignmentForm = useForm({
        name: "",
        description: "",
        contact_person: "",
        max_students: "6",
        attachments: [] as File[],
    });
    const moveForm = useForm({
        user_id: "",
        to_group_id: "",
    });
    const generateForm = useForm({
        class_ids: [] as number[],
    });
    const weekForm = useForm({
        name: projectWeek.name,
        description: projectWeek.description,
        client_name: projectWeek.client_name,
        start_date: projectWeek.start_date,
        end_date: projectWeek.end_date,
        grouping_mode: projectWeek.grouping_mode,
        self_group_max_students: projectWeek.self_group_max_students ? String(projectWeek.self_group_max_students) : "",
    });
    const isSelfServiceMode = weekForm.data.grouping_mode === "student_self_service";

    const submitAssignment: FormEventHandler = (event) => {
        event.preventDefault();
        assignmentForm.post(route("teacher.project-weeks.assignments.store", projectWeek.id), {
            forceFormData: true,
            onError: (errors) =>
                toast.error(
                    (errors as Record<string, string>).name ??
                        (errors as Record<string, string>).description ??
                        (errors as Record<string, string>).max_students ??
                        (errors as Record<string, string>).attachments ??
                        "Opdracht toevoegen mislukt.",
                ),
            onSuccess: () => {
                assignmentForm.reset("name", "description", "contact_person", "max_students", "attachments");
                assignmentForm.setData("max_students", "6");
                setIsCreateAssignmentOpen(false);
                toast.success("Opdracht toegevoegd.");
            },
        });
    };

    const generateDraft = () => {
        generateForm.post(route("teacher.project-weeks.draft.generate", projectWeek.id), {
            preserveScroll: true,
            onSuccess: () => {
                setIsGenerateDialogOpen(false);
                toast.success("Conceptgroepjes gegenereerd.");
            },
            onError: (errors) => {
                toast.error(
                    (errors as Record<string, string>).draft ??
                        (errors as Record<string, string>).class_ids ??
                        "Conceptgroepjes genereren mislukt.",
                );
            },
        });
    };
    const fillSelfServiceGroups = () => {
        generateForm.post(route("teacher.project-weeks.self-service.fill", projectWeek.id), {
            preserveScroll: true,
            onSuccess: () => {
                setIsGenerateDialogOpen(false);
                toast.success("Resterende studenten verwerkt.");
            },
            onError: (errors) => {
                toast.error(
                    (errors as Record<string, string>).class_ids ??
                        (errors as Record<string, string>).fill ??
                        "Aanvullen van self-service groepen mislukt.",
                );
            },
        });
    };

    const submitGroup: FormEventHandler = (event) => {
        event.preventDefault();
        groupForm.transform((data) => ({
            ...data,
            project_assignment_id: data.project_assignment_id ? Number(data.project_assignment_id) : null,
        }));
        groupForm.post(route("teacher.project-weeks.draft-groups.store", projectWeek.id), {
            onSuccess: () => {
                groupForm.reset();
                toast.success("Groep toegevoegd.");
            },
            onError: () => toast.error("Groep toevoegen mislukt."),
        });
    };

    useEffect(() => {
        const query = studentQuery.trim();
        const timer = window.setTimeout(async () => {
            if (query.length < 2) {
                setStudentSuggestions(students);
                setStudentSearchLoading(false);
                return;
            }

            setStudentSearchLoading(true);
            try {
                const response = await fetch(
                    route("teacher.project-weeks.students.search", {
                        projectWeek: projectWeek.id,
                        q: query,
                    }),
                    {
                        headers: {
                            Accept: "application/json",
                        },
                    },
                );
                const data = (await response.json()) as {
                    students?: StudentSuggestion[];
                };
                setStudentSuggestions(data.students ?? []);
            } catch {
                setStudentSuggestions([]);
            } finally {
                setStudentSearchLoading(false);
            }
        }, 300);

        return () => window.clearTimeout(timer);
    }, [projectWeek.id, studentQuery, students]);

    const publish = () =>
        router.post(route("teacher.project-weeks.publish", projectWeek.id), {}, {
            preserveScroll: true,
            onSuccess: () => toast.success("Projectweek gepubliceerd."),
            onError: (errors) =>
                toast.error(
                    (errors as Record<string, string>).publish ??
                        "Publiceren mislukt.",
                ),
        });

    const submitWeek: FormEventHandler = (event) => {
        event.preventDefault();
        weekForm.transform((data) => ({
            ...data,
            self_group_max_students: data.self_group_max_students
                ? Number(data.self_group_max_students)
                : null,
        }));
        weekForm.patch(route("teacher.project-weeks.update", projectWeek.id), {
            preserveScroll: true,
            onSuccess: () => toast.success("Projectweek bijgewerkt."),
            onError: () => toast.error("Projectweek bijwerken mislukt."),
        });
    };

    const submitAssignmentUpdate: FormEventHandler = (event) => {
        event.preventDefault();
        if (!editingAssignment) {
            return;
        }
        router.patch(
            route("teacher.project-weeks.assignments.update", [projectWeek.id, editingAssignment.id]),
            {
                name: editAssignmentForm.data.name,
                description: editAssignmentForm.data.description,
                contact_person: editAssignmentForm.data.contact_person,
                max_students: Number(editAssignmentForm.data.max_students),
                attachments: editAssignmentForm.data.attachments,
            },
            {
                forceFormData: true,
                onSuccess: () => {
                    setEditingAssignment(null);
                    editAssignmentForm.reset();
                    editAssignmentForm.setData("max_students", "6");
                    toast.success("Opdracht bijgewerkt.");
                },
                onError: () => toast.error("Opdracht bijwerken mislukt."),
            },
        );
    };

    const openEditAssignmentDialog = (assignment: Assignment) => {
        setEditingAssignment(assignment);
        editAssignmentForm.setData({
            name: assignment.name,
            description: assignment.description,
            contact_person: assignment.contact_person ?? "",
            max_students: String(assignment.max_students),
            attachments: [],
        });
    };

    const moveMemberLocally = (groups: DraftGroup[], userId: number, toGroupId: number): DraftGroup[] => {
        let movingMember: GroupMember | null = null;

        const stripped = groups.map((group) => ({
            ...group,
            members: group.members.filter((member) => {
                if (member.user_id === userId) {
                    movingMember = member;
                    return false;
                }
                return true;
            }),
        }));

        if (!movingMember) {
            return groups;
        }

        return stripped.map((group) =>
            group.id === toGroupId
                ? {
                      ...group,
                      members: [...group.members, movingMember as GroupMember],
                  }
                : group,
        );
    };

    const handleDragEnd = (event: DragEndEvent) => {
        const { active, over } = event;
        if (!over) {
            return;
        }

        const activeId = String(active.id);
        const overId = String(over.id);
        if (!activeId.startsWith("student-") || !overId.startsWith("group-")) {
            return;
        }

        const userId = Number(activeId.replace("student-", ""));
        const toGroupId = Number(overId.replace("group-", ""));

        const targetGroup = localGroups.find((group) => group.id === toGroupId);
        if (!targetGroup) {
            return;
        }

        const isAlreadyInTarget = targetGroup.members.some((member) => member.user_id === userId);
        if (isAlreadyInTarget) {
            return;
        }

        setDragError(null);
        const previousGroups = localGroups;
        const nextGroups = moveMemberLocally(previousGroups, userId, toGroupId);
        setLocalGroups(nextGroups);

        moveForm.transform(() => ({
            user_id: userId,
            to_group_id: toGroupId,
        }));
        moveForm.post(route("teacher.project-weeks.draft-members.move", projectWeek.id), {
            preserveScroll: true,
            onError: (errors: Record<string, string>) => {
                setLocalGroups(previousGroups);
                const message =
                    errors.move_member ??
                        "Verplaatsen is niet gelukt. Probeer opnieuw.";
                setDragError(message);
                toast.error(message);
            },
            onSuccess: () => {
                setDragError(null);
                toast.success("Student verplaatst.");
            },
        });
    };

    const maxPreference = Math.max(
        1,
        ...stats.preferences_per_assignment.map((item) => item.preference_count),
    );
    const hasAssignments = projectWeek.assignments.length > 0;
    const hasStudents = students.length > 0;
    const hasDraft = draft !== null && localGroups.length > 0;
    const hasUnassignedStudents = localGroups.some(
        (group) => group.project_assignment_id === null && group.members.length > 0,
    );
    const canGenerateDraft = true;
    const canPublish = hasAssignments;
    const removeSelfServiceMember = (groupId: number, memberId: number, memberName: string | null) => {
        if (!window.confirm(`Weet je zeker dat je ${memberName ?? "deze student"} uit het groepje wilt verwijderen?`)) {
            return;
        }
        router.delete(route("project-weeks.groups.members.destroy", {
            projectWeek: projectWeek.id,
            group: groupId,
            member: memberId,
        }), {
            preserveScroll: true,
            onSuccess: () => toast.success("Student verwijderd uit groepje."),
            onError: () => toast.error("Verwijderen mislukt."),
        });
    };
    const deleteSelfServiceGroup = (groupId: number, groupName: string) => {
        if (!window.confirm(`Weet je zeker dat je groep "${groupName}" wilt verwijderen?`)) {
            return;
        }
        router.delete(route("project-weeks.groups.destroy", {
            projectWeek: projectWeek.id,
            group: groupId,
        }), {
            preserveScroll: true,
            onSuccess: () => toast.success("Groep verwijderd."),
            onError: () => toast.error("Groep verwijderen mislukt."),
        });
    };

    return (
        <TeacherLayout
            title={projectWeek.name}
            subtitle="Projectweken > Detail"
            actions={
                <div className="flex flex-wrap items-center gap-2 text-sm">
                    <Link href={route("teacher.project-weeks.index")} className="text-[#6b7280] hover:underline">
                        Terug naar projectweken
                    </Link>
                    <span className={`rounded-full px-3 py-1 text-xs font-medium ${projectWeek.is_published ? 'bg-[#f8f0c8] text-[#6f5a00]' : 'bg-[#ececf1] text-[#555]'}`}>
                        {projectWeek.is_published ? 'active' : 'open'}
                    </span>
                    <Button onClick={() => setIsGenerateDialogOpen(true)} disabled={!canGenerateDraft}>
                        {projectWeek.grouping_mode === "student_self_service"
                            ? "Vul resterende studenten in"
                            : "Genereer groepjes"}
                    </Button>
                    <Button
                        variant="outline"
                        onClick={() => window.open(route("teacher.project-weeks.export.pdf", projectWeek.id), "_blank")}
                    >
                        Export PDF
                    </Button>
                    <Button onClick={publish} disabled={!canPublish} className="bg-[#f4c400] text-[#171717] hover:bg-[#e8b800]">
                        Publish
                    </Button>
                </div>
            }
        >
            <Head title={`Docent - ${projectWeek.name}`} />
                <div className="space-y-6">
                    {!hasAssignments && (
                        <div className="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            Voeg eerst minimaal 1 opdracht toe voordat je groepjes kunt genereren.
                        </div>
                    )}
                    {!hasStudents && (
                        <div className="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            Er zijn nog geen toewijsbare studenten met voorkeuren voor deze projectweek.
                        </div>
                    )}
                    {hasUnassignedStudents && (
                        <div className="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            Er staan nog studenten in "Nog niet ingedeeld". Dat blokkeert groepspublicatie, maar je kunt de projectweek wel al publiceren voor inschrijvingen.
                        </div>
                    )}
                    {page.props.flash?.warning && (
                        <div className="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            {page.props.flash.warning}
                        </div>
                    )}
                    <Card>
                        <CardContent className="space-y-4 p-6">
                            <h3 className="text-lg font-semibold">Instellingen</h3>
                            <form onSubmit={submitWeek} className="grid gap-2 md:grid-cols-2">
                                <Input
                                    value={weekForm.data.name}
                                    onChange={(e) => weekForm.setData("name", e.target.value)}
                                />
                                <Input
                                    value={weekForm.data.client_name}
                                    onChange={(e) => weekForm.setData("client_name", e.target.value)}
                                />
                                <Textarea
                                    className="md:col-span-2"
                                    value={weekForm.data.description}
                                    onChange={(e) => weekForm.setData("description", e.target.value)}
                                />
                                <Input
                                    type="date"
                                    value={weekForm.data.start_date}
                                    onChange={(e) => weekForm.setData("start_date", e.target.value)}
                                />
                                <Input
                                    type="date"
                                    value={weekForm.data.end_date}
                                    onChange={(e) => weekForm.setData("end_date", e.target.value)}
                                />
                                <Select
                                    value={weekForm.data.grouping_mode}
                                    onChange={(e) => weekForm.setData("grouping_mode", e.target.value as "teacher_managed" | "student_self_service")}
                                >
                                    <option value="teacher_managed">Docent maakt groepjes</option>
                                    <option value="student_self_service">Studenten maken zelf groepjes</option>
                                </Select>
                                {isSelfServiceMode && (
                                    <Input
                                        type="number"
                                        min={1}
                                        max={100}
                                        value={weekForm.data.self_group_max_students}
                                        onChange={(e) => weekForm.setData("self_group_max_students", e.target.value)}
                                        placeholder="Max studenten per self-service groep (optioneel)"
                                    />
                                )}
                                <div className="md:col-span-2">
                                    <InputError
                                        className="mb-2"
                                        message={
                                            weekForm.errors.name ??
                                            weekForm.errors.description ??
                                            weekForm.errors.client_name ??
                                            weekForm.errors.start_date ??
                                            weekForm.errors.end_date ??
                                            weekForm.errors.grouping_mode ??
                                            weekForm.errors.self_group_max_students
                                        }
                                    />
                                    <Button disabled={weekForm.processing}>Projectweek bijwerken</Button>
                                </div>
                            </form>
                            <div className="flex items-center justify-between">
                                <p className="text-sm font-medium">
                                    Status: {projectWeek.is_published ? 'Gepubliceerd' : 'Concept'}
                                </p>
                                <p className="text-xs text-[#6b7280]">Publiceren maakt dit zichtbaar voor studenten.</p>
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardContent className="space-y-4 p-6">
                            <h3 className="text-xl font-semibold">Stats</h3>
                            <p className="text-sm text-gray-600">
                                Studenten zonder voorkeur: {stats.students_without_preference}
                            </p>
                            <div className="space-y-2">
                                {stats.preferences_per_assignment.map((item) => (
                                    <div key={item.id}>
                                        <div className="mb-1 flex justify-between text-sm">
                                            <span>{item.name}</span>
                                            <span>{item.preference_count}</span>
                                        </div>
                                        <div className="h-3 rounded bg-gray-200">
                                            <div
                                                className="h-3 rounded bg-[#f4c400]"
                                                style={{
                                                    width: `${(item.preference_count / maxPreference) * 100}%`,
                                                }}
                                            />
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardContent className="space-y-4 p-6">
                            <div className="flex items-center justify-between">
                                <h3 className="text-xl font-semibold">Opdrachten</h3>
                                <Button
                                    onClick={() => setIsCreateAssignmentOpen(true)}
                                    className="bg-[#f4c400] text-[#171717] hover:bg-[#e8b800]"
                                >
                                    + Opdracht toevoegen
                                </Button>
                            </div>

                            <div className="space-y-2">
                                {projectWeek.assignments.map((assignment) => (
                                    <div
                                        key={assignment.id}
                                        className="rounded border border-gray-200 p-3 text-sm"
                                    >
                                        <p className="font-semibold text-[#171717]">{assignment.name}</p>
                                        <p className="mt-1 text-[#6b7280]">{assignment.description}</p>
                                        <p className="mt-1 text-xs text-[#6b7280]">
                                            Max: {assignment.max_students}
                                            {assignment.contact_person ? ` · Contact: ${assignment.contact_person}` : ""}
                                        </p>
                                        <p className="mt-1 text-xs text-[#6b7280]">
                                            {assignment.attachments.length > 0
                                                ? `Bestanden: ${assignment.attachments.map((item) => item.name).join(", ")}`
                                                : "Nog geen bestanden toegevoegd."}
                                        </p>
                                        <div className="mt-3">
                                            <Button variant="outline" onClick={() => openEditAssignmentDialog(assignment)}>
                                                Bewerken
                                            </Button>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardContent className="space-y-4 p-6">
                            {projectWeek.grouping_mode === "student_self_service" && (
                                <div className="space-y-4">
                                    <h3 className="text-xl font-semibold">Self-service groepjes</h3>
                                    {selfServiceGroups.length === 0 ? (
                                        <div className="rounded border border-dashed border-[#d9d9d9] px-4 py-4 text-sm text-[#6b7280]">
                                            Nog geen self-service groepjes beschikbaar.
                                        </div>
                                    ) : (
                                        <div className="space-y-3">
                                            {selfServiceGroups.map((group) => (
                                                <div key={group.id} className="rounded border border-[#e5e5e5] p-3">
                                                    <div className="flex items-center justify-between gap-2">
                                                        <div>
                                                            <p className="font-semibold text-[#171717]">{group.name}</p>
                                                            <p className="text-xs text-[#6b7280]">
                                                                {group.assignment_name ?? "Geen opdracht"} · Maker: {group.created_by_name ?? "Onbekend"}
                                                            </p>
                                                        </div>
                                                        <Button variant="outline" onClick={() => deleteSelfServiceGroup(group.id, group.name)}>
                                                            Verwijder groep
                                                        </Button>
                                                    </div>
                                                    <div className="mt-3 space-y-2">
                                                        {group.members.map((member) => (
                                                            <div key={`${group.id}-${member.id}`} className="flex items-center justify-between rounded bg-[#f7f7f9] px-3 py-2 text-sm">
                                                                <span>{member.name ?? "Onbekende student"} ({member.email ?? "-"})</span>
                                                                <Button
                                                                    variant="outline"
                                                                    className="h-7 px-2 text-xs"
                                                                    onClick={() => removeSelfServiceMember(group.id, member.id, member.name)}
                                                                >
                                                                    Uit groep zetten
                                                                </Button>
                                                            </div>
                                                        ))}
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            )}
                            {projectWeek.grouping_mode === "teacher_managed" && (
                                <>
                                    <div className="flex items-center justify-between">
                                        <h3 className="text-xl font-semibold">Conceptgroepjes</h3>
                                        <span className="text-sm text-[#6b7280]">Groepjes beheer je binnen deze projectweek.</span>
                                    </div>

                                    <form onSubmit={submitGroup} className="grid gap-3 md:grid-cols-3">
                                        <Input
                                            placeholder="Nieuwe groepsnaam"
                                            value={groupForm.data.name}
                                            onChange={(e) => groupForm.setData("name", e.target.value)}
                                        />
                                        <Select
                                            value={groupForm.data.project_assignment_id}
                                            onChange={(e) =>
                                                groupForm.setData("project_assignment_id", e.target.value)
                                            }
                                        >
                                            <option value="">Geen opdracht</option>
                                            {projectWeek.assignments.map((assignment) => (
                                                <option key={assignment.id} value={assignment.id}>
                                                    {assignment.name}
                                                </option>
                                            ))}
                                        </Select>
                                        <Button disabled={groupForm.processing}>Groep toevoegen</Button>
                                    </form>

                                    <div className="grid gap-3 md:grid-cols-3">
                                        <Input
                                            className="md:col-span-3"
                                            placeholder="Zoek student op naam of e-mail"
                                            value={studentQuery}
                                            onChange={(e) => {
                                                setStudentSearchTouched(true);
                                                setStudentQuery(e.target.value);
                                            }}
                                        />
                                        {studentSearchLoading && (
                                            <p className="md:col-span-3 text-xs text-[#6b7280]">
                                                Zoeksuggesties laden...
                                            </p>
                                        )}
                                        {!studentSearchLoading &&
                                            studentSearchTouched &&
                                            studentQuery.trim().length >= 2 &&
                                            studentSuggestions.length === 0 && (
                                                <p className="md:col-span-3 text-xs text-[#6b7280]">
                                                    Geen studenten gevonden.
                                                </p>
                                            )}
                                        <Select
                                            value={moveForm.data.user_id}
                                            onChange={(e) => moveForm.setData("user_id", e.target.value)}
                                        >
                                            <option value="">Kies student</option>
                                            {studentSuggestions.map((student) => (
                                                <option key={student.id} value={student.id}>
                                                    {student.name} ({student.email})
                                                </option>
                                            ))}
                                        </Select>
                                        <Select
                                            value={moveForm.data.to_group_id}
                                            onChange={(e) => moveForm.setData("to_group_id", e.target.value)}
                                        >
                                            <option value="">Kies groep</option>
                                            {localGroups.map((group) => (
                                                <option key={group.id} value={group.id}>
                                                    {group.name}
                                                </option>
                                            ))}
                                        </Select>
                                        <div className="flex items-end">
                                            <Button
                                                disabled={moveForm.processing || !moveForm.data.user_id || !moveForm.data.to_group_id}
                                                onClick={() => {
                                                    const userId = Number(moveForm.data.user_id);
                                                    const toGroupId = Number(moveForm.data.to_group_id);
                                                    if (!userId || !toGroupId) return;
                                                    const previous = localGroups;
                                                    setLocalGroups(moveMemberLocally(previous, userId, toGroupId));
                                                    moveForm.transform(() => ({ user_id: userId, to_group_id: toGroupId }));
                                                    moveForm.post(route("teacher.project-weeks.draft-members.move", projectWeek.id), {
                                                        preserveScroll: true,
                                                        onError: (errors: Record<string, string>) => {
                                                            setLocalGroups(previous);
                                                            setDragError(errors.move_member ?? "Verplaatsen mislukt.");
                                                        },
                                                    });
                                                }}
                                            >
                                                Verplaats student
                                            </Button>
                                        </div>
                                    </div>
                                    <InputError className="md:col-span-3" message={(moveForm.errors as Record<string, string>).move_member} />
                                    {dragError && (
                                        <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                                            {dragError}
                                        </div>
                                    )}

                                    <DndContext onDragEnd={handleDragEnd}>
                                        <div className="grid gap-3 md:grid-cols-2">
                                            {localGroups.length === 0 && (
                                                <div className="rounded-lg border border-dashed border-[#d9d9d9] px-4 py-6 text-sm text-[#6b7280]">
                                                    Nog geen conceptgroepen beschikbaar. Genereer eerst groepjes.
                                                </div>
                                            )}
                                            {localGroups.map((group) => (
                                                <DroppableGroupColumn
                                                    key={group.id}
                                                    groupId={group.id}
                                                    name={group.name}
                                                    assignmentName={group.project_assignment_name}
                                                    maxStudents={group.max_students}
                                                    members={group.members}
                                                />
                                            ))}
                                        </div>
                                    </DndContext>
                                    <div className="grid gap-2 md:grid-cols-2">
                                        {localGroups
                                            .filter((group) => group.project_assignment_id !== null)
                                            .map((group) => (
                                                <div key={`roles-${group.id}`} className="rounded border border-[#e5e5e5] px-3 py-2 text-xs text-[#6b7280]">
                                                    <span className="font-medium text-[#171717]">{group.name}</span>: FE {group.role_counts?.frontend ?? 0} / BE {group.role_counts?.backend ?? 0} / FS {group.role_counts?.fullstack ?? 0}
                                                </div>
                                            ))}
                                    </div>
                                </>
                            )}
                        </CardContent>
                    </Card>
                </div>

                <Dialog open={isCreateAssignmentOpen} onClose={setIsCreateAssignmentOpen} className="relative z-50">
                    <div className="fixed inset-0 bg-black/30" aria-hidden="true" />
                    <div className="fixed inset-0 flex items-center justify-center p-4">
                        <DialogPanel className="w-full max-w-2xl rounded-xl bg-white p-6 shadow-xl">
                            <DialogTitle className="text-lg font-semibold text-[#171717]">
                                Opdracht toevoegen
                            </DialogTitle>
                            <form onSubmit={submitAssignment} className="mt-4 grid gap-3 md:grid-cols-2">
                                <Input
                                    placeholder="Naam"
                                    value={assignmentForm.data.name}
                                    onChange={(e) => assignmentForm.setData("name", e.target.value)}
                                />
                                <Input
                                    placeholder="Contactpersoon"
                                    value={assignmentForm.data.contact_person}
                                    onChange={(e) => assignmentForm.setData("contact_person", e.target.value)}
                                />
                                <Textarea
                                    className="md:col-span-2"
                                    placeholder="Beschrijving"
                                    value={assignmentForm.data.description}
                                    onChange={(e) => assignmentForm.setData("description", e.target.value)}
                                />
                                <Input
                                    placeholder="Max studenten"
                                    type="number"
                                    min={1}
                                    value={assignmentForm.data.max_students}
                                    onChange={(e) => assignmentForm.setData("max_students", e.target.value)}
                                />
                                <Input
                                    type="file"
                                    multiple
                                    className="md:col-span-2"
                                    onChange={(e) =>
                                        assignmentForm.setData(
                                            "attachments",
                                            Array.from(e.target.files ?? []),
                                        )
                                    }
                                />
                                <InputError
                                    className="md:col-span-2"
                                    message={
                                        assignmentForm.errors.name ??
                                        assignmentForm.errors.description ??
                                        assignmentForm.errors.contact_person ??
                                        assignmentForm.errors.max_students ??
                                        assignmentForm.errors.attachments
                                    }
                                />
                                <div className="md:col-span-2 flex justify-end gap-2">
                                    <Button type="button" variant="outline" onClick={() => setIsCreateAssignmentOpen(false)}>
                                        Annuleren
                                    </Button>
                                    <Button disabled={assignmentForm.processing}>Opslaan</Button>
                                </div>
                            </form>
                        </DialogPanel>
                    </div>
                </Dialog>

                <Dialog open={isGenerateDialogOpen} onClose={setIsGenerateDialogOpen} className="relative z-50">
                    <div className="fixed inset-0 bg-black/30" aria-hidden="true" />
                    <div className="fixed inset-0 flex items-center justify-center p-4">
                        <DialogPanel className="w-full max-w-xl rounded-xl bg-white p-6 shadow-xl">
                            <DialogTitle className="text-lg font-semibold text-[#171717]">
                                {projectWeek.grouping_mode === "student_self_service"
                                    ? "Vul self-service groepjes aan"
                                    : "Genereer random groepjes"}
                            </DialogTitle>
                            <p className="mt-1 text-sm text-[#6b7280]">
                                {projectWeek.grouping_mode === "student_self_service"
                                    ? "Selecteer welke klassen je wilt controleren. Alleen studenten zonder groepje worden automatisch toegevoegd; bestaande groepsleden blijven staan."
                                    : "Selecteer welke klassen meedoen. Daarna worden studenten random ingedeeld met voorkeur voor minimaal 1 frontend en 1 backend per groep."}
                            </p>
                            <div className="mt-4 space-y-2">
                                {classes.map((classroom) => {
                                    const checked = generateForm.data.class_ids.includes(classroom.id);
                                    return (
                                        <label key={classroom.id} className="flex items-center gap-2 text-sm text-[#171717]">
                                            <input
                                                type="checkbox"
                                                checked={checked}
                                                onChange={(event) => {
                                                    const next = event.target.checked
                                                        ? [...generateForm.data.class_ids, classroom.id]
                                                        : generateForm.data.class_ids.filter((id) => id !== classroom.id);
                                                    generateForm.setData("class_ids", next);
                                                }}
                                            />
                                            {classroom.name}
                                        </label>
                                    );
                                })}
                            </div>
                            <InputError
                                className="mt-3"
                                message={
                                    (generateForm.errors.class_ids as unknown as string) ??
                                    (generateForm.errors["class_ids.0"] as unknown as string)
                                }
                            />
                            <div className="mt-4 flex justify-end gap-2">
                                <Button type="button" variant="outline" onClick={() => setIsGenerateDialogOpen(false)}>
                                    Annuleren
                                </Button>
                                <Button
                                    onClick={
                                        projectWeek.grouping_mode === "student_self_service"
                                            ? fillSelfServiceGroups
                                            : generateDraft
                                    }
                                    disabled={generateForm.processing || generateForm.data.class_ids.length === 0}
                                >
                                    {projectWeek.grouping_mode === "student_self_service" ? "Vul aan" : "Genereer"}
                                </Button>
                            </div>
                        </DialogPanel>
                    </div>
                </Dialog>

                <Dialog open={editingAssignment !== null} onClose={() => setEditingAssignment(null)} className="relative z-50">
                    <div className="fixed inset-0 bg-black/30" aria-hidden="true" />
                    <div className="fixed inset-0 flex items-center justify-center p-4">
                        <DialogPanel className="w-full max-w-2xl rounded-xl bg-white p-6 shadow-xl">
                            <DialogTitle className="text-lg font-semibold text-[#171717]">
                                Opdracht bewerken
                            </DialogTitle>
                            <form onSubmit={submitAssignmentUpdate} className="mt-4 grid gap-3 md:grid-cols-2">
                                <Input
                                    value={editAssignmentForm.data.name}
                                    onChange={(e) => editAssignmentForm.setData("name", e.target.value)}
                                />
                                <Input
                                    value={editAssignmentForm.data.contact_person}
                                    onChange={(e) => editAssignmentForm.setData("contact_person", e.target.value)}
                                    placeholder="Contactpersoon"
                                />
                                <Textarea
                                    className="md:col-span-2"
                                    value={editAssignmentForm.data.description}
                                    onChange={(e) => editAssignmentForm.setData("description", e.target.value)}
                                />
                                <Input
                                    type="number"
                                    min={1}
                                    value={editAssignmentForm.data.max_students}
                                    onChange={(e) => editAssignmentForm.setData("max_students", e.target.value)}
                                />
                                <Input
                                    type="file"
                                    multiple
                                    className="md:col-span-2"
                                    onChange={(e) =>
                                        editAssignmentForm.setData(
                                            "attachments",
                                            Array.from(e.target.files ?? []),
                                        )
                                    }
                                />
                                {editingAssignment && (
                                    <p className="md:col-span-2 text-xs text-[#6b7280]">
                                        Bestaande bestanden: {editingAssignment.attachments.map((item) => item.name).join(", ") || "geen"}
                                    </p>
                                )}
                                <div className="md:col-span-2 flex justify-end gap-2">
                                    <Button type="button" variant="outline" onClick={() => setEditingAssignment(null)}>
                                        Annuleren
                                    </Button>
                                    <Button disabled={editAssignmentForm.processing}>Opslaan</Button>
                                </div>
                            </form>
                        </DialogPanel>
                    </div>
                </Dialog>
        </TeacherLayout>
    );
}
