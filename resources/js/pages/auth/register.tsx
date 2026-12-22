import { Form, Head } from '@inertiajs/react';
import { InfoIcon } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

type PlanRoleOption = {
    value: string;
    label: string;
};

type PlanOption = {
    slug: string;
    name: string;
    max_users: number;
    role_locked: boolean;
    roles: PlanRoleOption[];
};

type Props = {
    passwordRules: string;
    plans: PlanOption[];
};

export default function Register({ passwordRules, plans }: Props) {
    const initialPlan = plans[0] ?? null;
    const [planSlug, setPlanSlug] = useState(initialPlan?.slug ?? '');
    const [roleValue, setRoleValue] = useState(
        initialPlan?.roles[0]?.value ?? '',
    );

    const selectedPlan =
        plans.find((plan) => plan.slug === planSlug) ?? initialPlan;
    const roleLocked = selectedPlan?.role_locked ?? false;

    const handlePlanChange = (nextSlug: string) => {
        setPlanSlug(nextSlug);

        const nextPlan = plans.find((plan) => plan.slug === nextSlug);
        const nextRoles = nextPlan?.roles ?? [];

        setRoleValue((currentRole) =>
            nextRoles.some((role) => role.value === currentRole)
                ? currentRole
                : (nextRoles[0]?.value ?? ''),
        );
    };

    if (plans.length === 0) {
        return (
            <>
                <Head title="Register" />
                <Alert>
                    <InfoIcon />
                    <AlertTitle>Registration is not available yet</AlertTitle>
                    <AlertDescription>
                        No subscription plans are open for sign-up right now.
                        Please try again later.
                    </AlertDescription>
                </Alert>
                <div className="text-center text-sm text-muted-foreground">
                    Already have an account?{' '}
                    <TextLink href={login()}>Log in</TextLink>
                </div>
            </>
        );
    }

    return (
        <>
            <Head title="Register" />
            <Form
                {...store.form()}
                resetOnSuccess={['password', 'password_confirmation']}
                disableWhileProcessing
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-6">
                            <div className="grid gap-2">
                                <Label htmlFor="laboratory_name">
                                    Laboratory name
                                </Label>
                                <Input
                                    id="laboratory_name"
                                    type="text"
                                    required
                                    autoFocus
                                    tabIndex={1}
                                    autoComplete="organization"
                                    name="laboratory_name"
                                    placeholder="Kabul Central Laboratory"
                                />
                                <InputError
                                    message={errors.laboratory_name}
                                    className="mt-2"
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="name">Owner name</Label>
                                <Input
                                    id="name"
                                    type="text"
                                    required
                                    tabIndex={2}
                                    autoComplete="name"
                                    name="name"
                                    placeholder="Full name"
                                />
                                <InputError
                                    message={errors.name}
                                    className="mt-2"
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email">Email address</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    required
                                    tabIndex={3}
                                    autoComplete="email"
                                    name="email"
                                    placeholder="email@example.com"
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="plan">Plan</Label>
                                <Select
                                    value={planSlug}
                                    onValueChange={handlePlanChange}
                                >
                                    <SelectTrigger
                                        id="plan"
                                        tabIndex={4}
                                        className="w-full"
                                    >
                                        <SelectValue placeholder="Select a plan" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {plans.map((plan) => (
                                            <SelectItem
                                                key={plan.slug}
                                                value={plan.slug}
                                            >
                                                {plan.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <input
                                    type="hidden"
                                    name="plan"
                                    value={planSlug}
                                />
                                <InputError message={errors.plan} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="role">Role</Label>
                                <Select
                                    value={roleValue}
                                    onValueChange={setRoleValue}
                                    disabled={roleLocked}
                                >
                                    <SelectTrigger
                                        id="role"
                                        tabIndex={5}
                                        className="w-full"
                                    >
                                        <SelectValue placeholder="Select a role" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {(selectedPlan?.roles ?? []).map(
                                            (role) => (
                                                <SelectItem
                                                    key={role.value}
                                                    value={role.value}
                                                >
                                                    {role.label}
                                                </SelectItem>
                                            ),
                                        )}
                                    </SelectContent>
                                </Select>
                                <input
                                    type="hidden"
                                    name="role"
                                    value={roleValue}
                                />
                                <InputError message={errors.role} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password">Password</Label>
                                <PasswordInput
                                    id="password"
                                    required
                                    tabIndex={6}
                                    autoComplete="new-password"
                                    name="password"
                                    placeholder="Password"
                                    passwordrules={passwordRules}
                                />
                                <InputError message={errors.password} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password_confirmation">
                                    Confirm password
                                </Label>
                                <PasswordInput
                                    id="password_confirmation"
                                    required
                                    tabIndex={7}
                                    autoComplete="new-password"
                                    name="password_confirmation"
                                    placeholder="Confirm password"
                                    passwordrules={passwordRules}
                                />
                                <InputError
                                    message={errors.password_confirmation}
                                />
                            </div>

                            <Button
                                type="submit"
                                className="mt-2 w-full"
                                tabIndex={8}
                                data-test="register-user-button"
                            >
                                {processing && <Spinner />}
                                Create account
                            </Button>
                        </div>

                        <div className="text-center text-sm text-muted-foreground">
                            Already have an account?{' '}
                            <TextLink href={login()} tabIndex={9}>
                                Log in
                            </TextLink>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}

Register.layout = {
    title: 'Create an account',
    description: 'Enter your details below to create your account',
};
