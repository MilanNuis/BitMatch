import CreateStudentDialog from "@/Components/teacher/students/CreateStudentDialog";
import EditStudentDialog from "@/Components/teacher/students/EditStudentDialog";
import { Button } from "@/Components/ui/button";
import { Input } from "@/Components/ui/input";
import {
    Pagination,
    PaginationContent,
    PaginationEllipsis,
    PaginationItem,
    PaginationLink,
    PaginationNext,
    PaginationPrevious,
} from "@/Components/ui/pagination";
import { Select } from "@/Components/ui/select";
import TeacherLayout from "@/Layouts/TeacherLayout";
import { Head, router, useForm } from "@inertiajs/react";
import { useEffect, useMemo, useState } from "react";
import { toast } from "sonner";

type Classroom = {
    id: number;
    name: string;
};

type Student = {
    id: number;
    name: string;
    email: string;
    student_number: string;
    developer_type: string;
    class_id: number | null;
    class_name: string | null;
};

type StudentFormData = {
    name: string;
    email: string;
    student_number: string;
    developer_type: string;
    class_id: string;
    password: string;
};

const emptyForm: StudentFormData = {
    name: "",
    email: "",
    student_number: "",
    developer_type: "",
    class_id: "",
    password: "",
};

const formatDeveloperType = (value: string) =>
    value.length === 0 ? "-" : value.charAt(0).toUpperCase() + value.slice(1);

export default function TeacherStudentsIndex({
    students,
    pagination,
    filters,
    classes,
    developerTypes,
}: {
    students: Student[];
    pagination: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
    filters: {
        search: string;
        class_id: string;
    };
    classes: Classroom[];
    developerTypes: string[];
}) {
    const [isCreateOpen, setIsCreateOpen] = useState(false);
    const [editingStudent, setEditingStudent] = useState<Student | null>(null);
    const [searchQuery, setSearchQuery] = useState(filters.search ?? "");
    const [classFilter, setClassFilter] = useState(filters.class_id ?? "");

    const createForm = useForm<StudentFormData>({ ...emptyForm });
    const editForm = useForm<StudentFormData>({ ...emptyForm });
    useEffect(() => {
        setSearchQuery(filters.search ?? "");
        setClassFilter(filters.class_id ?? "");
    }, [filters.class_id, filters.search]);

    useEffect(() => {
        const timer = window.setTimeout(() => {
            router.get(
                route("teacher.students.index"),
                {
                    search: searchQuery || undefined,
                    class_id: classFilter || undefined,
                    page: 1,
                },
                {
                    preserveState: true,
                    replace: true,
                    only: ["students", "pagination", "filters"],
                },
            );
        }, 300);

        return () => window.clearTimeout(timer);
    }, [classFilter, searchQuery]);

    const currentPage = pagination.current_page;
    const totalPages = Math.max(1, pagination.last_page);
    const visiblePages = useMemo(() => {
        if (totalPages <= 5) {
            return Array.from({ length: totalPages }, (_, index) => index + 1);
        }

        if (currentPage <= 3) {
            return [1, 2, 3, 4, totalPages];
        }

        if (currentPage >= totalPages - 2) {
            return [
                1,
                totalPages - 3,
                totalPages - 2,
                totalPages - 1,
                totalPages,
            ];
        }

        return [
            1,
            currentPage - 1,
            currentPage,
            currentPage + 1,
            totalPages,
        ];
    }, [currentPage, totalPages]);

    const goToPage = (page: number) => {
        router.get(
            route("teacher.students.index"),
            {
                search: searchQuery || undefined,
                class_id: classFilter || undefined,
                page,
            },
            {
                preserveState: true,
                replace: true,
                only: ["students", "pagination", "filters"],
            },
        );
    };

    const openEditDialog = (student: Student) => {
        setEditingStudent(student);
        editForm.setData({
            name: student.name,
            email: student.email,
            student_number: student.student_number,
            developer_type: student.developer_type ?? "",
            class_id: student.class_id ? String(student.class_id) : "",
            password: "",
        });
        editForm.clearErrors();
    };

    const submitCreate = () => {
        createForm.post(route("teacher.students.store"), {
            onSuccess: () => {
                createForm.reset();
                setIsCreateOpen(false);
                toast.success("Student aangemaakt.");
            },
            onError: () => toast.error("Student aanmaken mislukt."),
        });
    };

    const submitEdit = () => {
        if (!editingStudent) {
            return;
        }

        editForm.patch(route("teacher.students.update", editingStudent.id), {
            onSuccess: () => {
                setEditingStudent(null);
                editForm.reset();
                toast.success("Student bijgewerkt.");
            },
            onError: () => toast.error("Student bijwerken mislukt."),
        });
    };

    return (
        <TeacherLayout
            title="Studenten"
            subtitle="Beheer > Studenten"
            actions={
                <div className="flex items-center gap-2">
                    <Button
                        onClick={() => {
                            createForm.reset();
                            createForm.clearErrors();
                            setIsCreateOpen(true);
                        }}
                        className="bg-[#f4c400] text-[#171717] hover:bg-[#e8b800]"
                    >
                        Nieuwe student
                    </Button>
                </div>
            }
        >
            <Head title="Docent - Studenten" />

            <div className="flex items-center justify-between">
                <h3 className="text-xl font-semibold">Alle studenten</h3>
                <p className="text-sm text-[#6b7280]">
                    {pagination.total} student(en)
                </p>
            </div>

            <div className="space-y-4">
                <div className="grid gap-3 md:grid-cols-2">
                    <Input
                        placeholder="Zoek op naam, e-mail of studentnummer"
                        value={searchQuery}
                        onChange={(event) => {
                            setSearchQuery(event.target.value);
                        }}
                    />
                    <Select
                        value={classFilter}
                        onChange={(event) => {
                            setClassFilter(event.target.value);
                        }}
                    >
                        <option value="">Alle klassen</option>
                        {classes.map((classroom) => (
                            <option key={classroom.id} value={classroom.id}>
                                {classroom.name}
                            </option>
                        ))}
                    </Select>
                </div>

                {students.length === 0 && (
                    <div className="rounded-lg border border-dashed border-[#d9d9d9] px-4 py-6 text-sm text-[#6b7280]">
                        Geen studenten gevonden voor deze zoek/filter
                        combinatie.
                    </div>
                )}

                {students.length > 0 && (
                    <>
                        <div className="overflow-x-auto rounded-lg border border-[#e5e7eb]">
                            <table className="min-w-full border-collapse text-sm">
                                <thead className="bg-[#f9fafb] text-left text-[#374151]">
                                    <tr>
                                        <th className="px-4 py-3 font-semibold">
                                            Naam
                                        </th>
                                        <th className="px-4 py-3 font-semibold">
                                            E-mail
                                        </th>
                                        <th className="px-4 py-3 font-semibold">
                                            Studentnummer
                                        </th>
                                        <th className="px-4 py-3 font-semibold">
                                            Type
                                        </th>
                                        <th className="px-4 py-3 font-semibold">
                                            Klas
                                        </th>
                                        <th className="px-4 py-3 text-right font-semibold">
                                            Actie
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {students.map((student) => (
                                        <tr
                                            key={student.id}
                                            className="border-t border-[#e5e7eb]"
                                        >
                                            <td className="px-4 py-3 font-medium text-[#171717]">
                                                {student.name}
                                            </td>
                                            <td className="px-4 py-3 text-[#4b5563]">
                                                {student.email}
                                            </td>
                                            <td className="px-4 py-3 text-[#4b5563]">
                                                {student.student_number}
                                            </td>
                                            <td className="px-4 py-3 text-[#4b5563]">
                                                {formatDeveloperType(
                                                    student.developer_type,
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-[#4b5563]">
                                                {student.class_name ??
                                                    "Geen klas"}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                <Button
                                                    variant="outline"
                                                    onClick={() =>
                                                        openEditDialog(student)
                                                    }
                                                >
                                                    Bewerken
                                                </Button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <Pagination>
                            <PaginationContent>
                                <PaginationItem>
                                    <PaginationPrevious
                                        onClick={() =>
                                            goToPage(Math.max(1, currentPage - 1))
                                        }
                                        disabled={currentPage <= 1}
                                    />
                                </PaginationItem>

                                {visiblePages.map((page, index) => {
                                    const prevPage = visiblePages[index - 1];
                                    const showEllipsis =
                                        index > 0 &&
                                        prevPage !== undefined &&
                                        page - prevPage > 1;

                                    return (
                                        <PaginationItem key={page}>
                                            {showEllipsis && (
                                                <PaginationEllipsis />
                                            )}
                                            <PaginationLink
                                                isActive={
                                                    page === currentPage
                                                }
                                                onClick={() => goToPage(page)}
                                            >
                                                {page}
                                            </PaginationLink>
                                        </PaginationItem>
                                    );
                                })}

                                <PaginationItem>
                                    <PaginationNext
                                        onClick={() =>
                                            goToPage(
                                                Math.min(totalPages, currentPage + 1),
                                            )
                                        }
                                        disabled={currentPage >= totalPages}
                                    />
                                </PaginationItem>
                            </PaginationContent>
                        </Pagination>
                    </>
                )}
            </div>

            <CreateStudentDialog
                open={isCreateOpen}
                onClose={() => setIsCreateOpen(false)}
                onSubmit={submitCreate}
                classes={classes}
                developerTypes={developerTypes}
                data={createForm.data}
                errors={createForm.errors}
                processing={createForm.processing}
                setData={(field, value) => createForm.setData(field, value)}
            />

            <EditStudentDialog
                open={editingStudent !== null}
                onClose={() => setEditingStudent(null)}
                onSubmit={submitEdit}
                classes={classes}
                developerTypes={developerTypes}
                data={editForm.data}
                errors={editForm.errors}
                processing={editForm.processing}
                setData={(field, value) => editForm.setData(field, value)}
            />
        </TeacherLayout>
    );
}
