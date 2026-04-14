import InputError from '@/Components/InputError';
import { Input } from '@/Components/ui/input';
import { Select } from '@/Components/ui/select';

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

type StudentFormFieldsProps = {
    data: StudentFormData;
    errors: Partial<Record<keyof StudentFormData, string>>;
    classes: Classroom[];
    developerTypes: string[];
    setData: (field: keyof StudentFormData, value: string) => void;
    passwordRequired?: boolean;
};

const formatDeveloperType = (value: string): string =>
    value.length === 0 ? value : value.charAt(0).toUpperCase() + value.slice(1);

export default function StudentFormFields({
    data,
    errors,
    classes,
    developerTypes,
    setData,
    passwordRequired = false,
}: StudentFormFieldsProps) {
    return (
        <div className="grid gap-3 md:grid-cols-2">
            <Input
                placeholder="Naam"
                value={data.name}
                onChange={(e) => setData('name', e.target.value)}
            />
            <Input
                placeholder="E-mail"
                type="email"
                value={data.email}
                onChange={(e) => setData('email', e.target.value)}
            />
            <Input
                placeholder="Studentnummer"
                value={data.student_number}
                onChange={(e) => setData('student_number', e.target.value)}
            />
            <Select
                value={data.developer_type}
                onChange={(e) => setData('developer_type', e.target.value)}
            >
                <option value="">Kies developer type</option>
                {developerTypes.map((type) => (
                    <option key={type} value={type}>
                        {formatDeveloperType(type)}
                    </option>
                ))}
            </Select>
            <Select
                value={data.class_id}
                onChange={(e) => setData('class_id', e.target.value)}
            >
                <option value="">Kies klas</option>
                {classes.map((classroom) => (
                    <option key={classroom.id} value={classroom.id}>
                        {classroom.name}
                    </option>
                ))}
            </Select>
            <Input
                placeholder={passwordRequired ? 'Wachtwoord (verplicht)' : 'Wachtwoord (optioneel)'}
                type="password"
                value={data.password}
                onChange={(e) => setData('password', e.target.value)}
            />

            <InputError className="md:col-span-2" message={errors.name} />
            <InputError className="md:col-span-2" message={errors.email} />
            <InputError className="md:col-span-2" message={errors.student_number} />
            <InputError className="md:col-span-2" message={errors.developer_type} />
            <InputError className="md:col-span-2" message={errors.class_id} />
            <InputError className="md:col-span-2" message={errors.password} />
        </div>
    );
}
