import InputError from '@/Components/InputError';
import { Button } from '@/Components/ui/button';
import { Card, CardContent } from '@/Components/ui/card';
import { Input } from '@/Components/ui/input';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

export default function Register() {
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        email: '',
        student_number: '',
        password: '',
        password_confirmation: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        post(route('register'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <GuestLayout>
            <Head title="Register" />

            <Card className="border-none shadow-none">
                <CardContent className="p-0">
                    <div className="mb-8 text-center">
                        <h1 className="text-3xl font-extrabold text-[#171717]">
                            Maak je account aan
                        </h1>
                        <p className="mt-2 text-sm text-[#6b7280]">
                            Gebruik je schoolgegevens om te starten met Bitmatch.
                        </p>
                    </div>

                    <form onSubmit={submit} className="space-y-5">
                        <div>
                            <label
                                htmlFor="name"
                                className="text-sm font-medium text-[#171717]"
                            >
                                Name
                            </label>

                            <Input
                                id="name"
                                name="name"
                                value={data.name}
                                className="mt-1"
                                autoComplete="name"
                                onChange={(e) => setData('name', e.target.value)}
                                required
                            />

                            <InputError message={errors.name} className="mt-2" />
                        </div>

                        <div className="mt-4">
                            <label
                                htmlFor="email"
                                className="text-sm font-medium text-[#171717]"
                            >
                                School Email
                            </label>

                            <Input
                                id="email"
                                type="email"
                                name="email"
                                value={data.email}
                                className="mt-1"
                                autoComplete="username"
                                onChange={(e) => setData('email', e.target.value)}
                                required
                            />

                            <InputError message={errors.email} className="mt-2" />
                        </div>

                        <div className="mt-4">
                            <label
                                htmlFor="student_number"
                                className="text-sm font-medium text-[#171717]"
                            >
                                Student Number
                            </label>

                            <Input
                                id="student_number"
                                type="text"
                                name="student_number"
                                value={data.student_number}
                                className="mt-1"
                                autoComplete="off"
                                onChange={(e) =>
                                    setData('student_number', e.target.value)
                                }
                                required
                            />

                            <InputError
                                message={errors.student_number}
                                className="mt-2"
                            />
                        </div>

                        <div className="mt-4">
                            <label
                                htmlFor="password"
                                className="text-sm font-medium text-[#171717]"
                            >
                                Password
                            </label>

                            <Input
                                id="password"
                                type="password"
                                name="password"
                                value={data.password}
                                className="mt-1"
                                autoComplete="new-password"
                                onChange={(e) => setData('password', e.target.value)}
                                required
                            />

                            <InputError message={errors.password} className="mt-2" />
                        </div>

                        <div className="mt-4">
                            <label
                                htmlFor="password_confirmation"
                                className="text-sm font-medium text-[#171717]"
                            >
                                Confirm Password
                            </label>

                            <Input
                                id="password_confirmation"
                                type="password"
                                name="password_confirmation"
                                value={data.password_confirmation}
                                className="mt-1"
                                autoComplete="new-password"
                                onChange={(e) =>
                                    setData('password_confirmation', e.target.value)
                                }
                                required
                            />

                            <InputError
                                message={errors.password_confirmation}
                                className="mt-2"
                            />
                        </div>

                        <div className="flex items-center justify-between pt-2">
                            <Link
                                href={route('login')}
                                className="text-sm font-medium text-[#6b7280] underline hover:text-[#171717]"
                            >
                                Heb je al een account?
                            </Link>

                            <Button type="submit" disabled={processing}>
                                Register
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </GuestLayout>
    );
}
