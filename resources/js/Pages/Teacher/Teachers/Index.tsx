import CreateTeacherDialog from '@/Components/teacher/teachers/CreateTeacherDialog';
import { Button } from '@/Components/ui/button';
import TeacherLayout from '@/Layouts/TeacherLayout';
import { Head, useForm } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { toast } from 'sonner';

type Teacher = {
    id: number;
    name: string;
    email: string;
};

type TeacherFormData = {
    name: string;
    email: string;
};

const emptyForm: TeacherFormData = {
    name: '',
    email: '',
};

export default function TeacherTeachersIndex({
    teachers,
}: {
    teachers: Teacher[];
}) {
    const [isCreateOpen, setIsCreateOpen] = useState(false);
    const createForm = useForm<TeacherFormData>({ ...emptyForm });

    const sortedTeachers = useMemo(
        () => [...teachers].sort((a, b) => a.name.localeCompare(b.name)),
        [teachers],
    );

    const submitCreate = () => {
        createForm.post(route('teacher.teachers.store'), {
            onSuccess: () => {
                createForm.reset();
                setIsCreateOpen(false);
                toast.success('Docent aangemaakt.');
            },
            onError: () => toast.error('Docent aanmaken mislukt.'),
        });
    };

    return (
        <TeacherLayout
            title="Docenten"
            subtitle="Beheer > Docenten"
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
                        Nieuwe docent
                    </Button>
                </div>
            }
        >
            <Head title="Docent - Docenten" />

            <div className="flex items-center justify-between">
                <h3 className="text-xl font-semibold">Alle docenten</h3>
                <p className="text-sm text-[#6b7280]">{sortedTeachers.length} docent(en)</p>
            </div>

            <div className="mt-4 space-y-4">
                {sortedTeachers.length === 0 && (
                    <div className="rounded-lg border border-dashed border-[#d9d9d9] px-4 py-6 text-sm text-[#6b7280]">
                        Er zijn nog geen docenten beschikbaar.
                    </div>
                )}

                {sortedTeachers.length > 0 && (
                    <div className="overflow-x-auto rounded-lg border border-[#e5e7eb]">
                        <table className="min-w-full border-collapse text-sm">
                            <thead className="bg-[#f9fafb] text-left text-[#374151]">
                                <tr>
                                    <th className="px-4 py-3 font-semibold">Naam</th>
                                    <th className="px-4 py-3 font-semibold">E-mail</th>
                                </tr>
                            </thead>
                            <tbody>
                                {sortedTeachers.map((teacher) => (
                                    <tr key={teacher.id} className="border-t border-[#e5e7eb]">
                                        <td className="px-4 py-3 font-medium text-[#171717]">{teacher.name}</td>
                                        <td className="px-4 py-3 text-[#4b5563]">{teacher.email}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            <CreateTeacherDialog
                open={isCreateOpen}
                onClose={() => setIsCreateOpen(false)}
                onSubmit={submitCreate}
                data={createForm.data}
                errors={createForm.errors}
                processing={createForm.processing}
                setData={(field, value) => createForm.setData(field, value)}
            />
        </TeacherLayout>
    );
}
