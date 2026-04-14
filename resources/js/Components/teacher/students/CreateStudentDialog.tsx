import { Button } from '@/Components/ui/button';
import { Dialog, DialogPanel, DialogTitle } from '@headlessui/react';
import StudentFormFields from './StudentFormFields';

type Classroom = {
    id: number;
    name: string;
};

type StudentFormData = {
    name: string;
    email: string;
    student_number: string;
    developer_type: string;
    class_id: string;
    password: string;
};

type CreateStudentDialogProps = {
    open: boolean;
    onClose: () => void;
    onSubmit: () => void;
    classes: Classroom[];
    developerTypes: string[];
    data: StudentFormData;
    errors: Partial<Record<keyof StudentFormData, string>>;
    processing: boolean;
    setData: (field: keyof StudentFormData, value: string) => void;
};

export default function CreateStudentDialog({
    open,
    onClose,
    onSubmit,
    classes,
    developerTypes,
    data,
    errors,
    processing,
    setData,
}: CreateStudentDialogProps) {
    return (
        <Dialog open={open} onClose={onClose} className="relative z-50">
            <div className="fixed inset-0 bg-black/30" aria-hidden="true" />
            <div className="fixed inset-0 flex items-center justify-center p-4">
                <DialogPanel className="w-full max-w-2xl rounded-xl bg-white p-6 shadow-xl">
                    <DialogTitle className="text-lg font-semibold text-[#171717]">
                        Nieuwe student
                    </DialogTitle>

                    <div className="mt-4 space-y-4">
                        <StudentFormFields
                            data={data}
                            errors={errors}
                            classes={classes}
                            developerTypes={developerTypes}
                            setData={setData}
                            passwordRequired
                        />

                        <div className="flex justify-end gap-2">
                            <Button type="button" variant="outline" onClick={onClose}>
                                Annuleren
                            </Button>
                            <Button type="button" disabled={processing} onClick={onSubmit}>
                                Opslaan
                            </Button>
                        </div>
                    </div>
                </DialogPanel>
            </div>
        </Dialog>
    );
}
