import InputError from '@/Components/InputError';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Dialog, DialogPanel, DialogTitle } from '@headlessui/react';

type TeacherFormData = {
    name: string;
    email: string;
};

type CreateTeacherDialogProps = {
    open: boolean;
    onClose: () => void;
    onSubmit: () => void;
    data: TeacherFormData;
    errors: Partial<Record<keyof TeacherFormData, string>>;
    processing: boolean;
    setData: (field: keyof TeacherFormData, value: string) => void;
};

export default function CreateTeacherDialog({
    open,
    onClose,
    onSubmit,
    data,
    errors,
    processing,
    setData,
}: CreateTeacherDialogProps) {
    return (
        <Dialog open={open} onClose={onClose} className="relative z-50">
            <div className="fixed inset-0 bg-black/30" aria-hidden="true" />
            <div className="fixed inset-0 flex items-center justify-center p-4">
                <DialogPanel className="w-full max-w-xl rounded-xl bg-white p-6 shadow-xl">
                    <DialogTitle className="text-lg font-semibold text-[#171717]">
                        Nieuwe docent
                    </DialogTitle>

                    <div className="mt-4 space-y-4">
                        <div className="grid gap-3">
                            <Input
                                placeholder="Naam"
                                value={data.name}
                                onChange={(e) => setData('name', e.target.value)}
                            />
                            <Input
                                type="email"
                                placeholder="E-mail"
                                value={data.email}
                                onChange={(e) => setData('email', e.target.value)}
                            />
                            <InputError message={errors.name} />
                            <InputError message={errors.email} />
                        </div>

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
