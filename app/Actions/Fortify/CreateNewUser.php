<?php

namespace App\Actions\Fortify;

use App\Actions\Onboarding\RegisterLaboratory;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator as LaravelValidator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Laboratories that may be registered from one IP address per hour.
     */
    public const int MAX_REGISTRATIONS_PER_HOUR = 5;

    public function __construct(private readonly RegisterLaboratory $registerLaboratory) {}

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $throttleKey = $this->throttleKey();

        $this->ensureIsNotRateLimited($throttleKey);

        $plan = null;

        $validator = Validator::make($input, [
            'laboratory_name' => ['required', 'string', 'max:255'],
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'plan' => ['required', 'string'],
            'role' => ['nullable', 'string'],
        ], [
            'email.unique' => 'An account with this email address already exists.',
            'plan.required' => 'The selected plan is not available.',
            'plan.string' => 'The selected plan is not available.',
        ]);

        $validator->after(function (LaravelValidator $validator) use ($input, &$plan): void {
            $this->validateLaboratoryName($validator, $input);
            $plan = $this->validatePlanAndRole($validator, $input);
        });

        /** @var array{laboratory_name: string, name: string, email: string, password: string, plan: string, role?: string|null} $validated */
        $validated = $validator->validate();

        /** @var Plan $plan The after hook resolved the plan, or validation failed above. */
        $role = $plan->isSolo()
            ? UserRole::Owner
            : UserRole::from((string) ($validated['role'] ?? ''));

        $user = $this->registerLaboratory->handle(
            laboratoryName: $validated['laboratory_name'],
            ownerName: $validated['name'],
            email: $validated['email'],
            password: $validated['password'],
            plan: $plan,
            role: $role,
        );

        RateLimiter::hit($throttleKey, 3600);

        return $user;
    }

    /**
     * The rate limiter key for registrations from the current IP address.
     */
    private function throttleKey(): string
    {
        return 'register|'.request()->ip();
    }

    /**
     * Stop bulk sign-ups: each registration seeds a full laboratory workspace.
     *
     * @throws ValidationException
     */
    private function ensureIsNotRateLimited(string $throttleKey): void
    {
        if (! RateLimiter::tooManyAttempts($throttleKey, self::MAX_REGISTRATIONS_PER_HOUR)) {
            return;
        }

        $minutes = (int) ceil(RateLimiter::availableIn($throttleKey) / 60);

        throw ValidationException::withMessages([
            'email' => sprintf(
                'Too many laboratories have been registered from this network. Please try again in %d %s.',
                $minutes,
                Str::plural('minute', $minutes),
            ),
        ]);
    }

    /**
     * Ensure the laboratory name maps to a unique tenant slug.
     *
     * @param  array<string, string>  $input
     */
    private function validateLaboratoryName(LaravelValidator $validator, array $input): void
    {
        $laboratoryName = $input['laboratory_name'] ?? null;

        if (! is_string($laboratoryName) || $laboratoryName === '') {
            return;
        }

        $slug = Str::slug($laboratoryName);

        if ($slug === '') {
            $validator->errors()->add('laboratory_name', 'The laboratory name must contain letters or numbers.');

            return;
        }

        if (Tenant::query()->where('slug', $slug)->exists()) {
            $validator->errors()->add(
                'laboratory_name',
                'A laboratory with this name already exists. Please choose a different name.',
            );
        }
    }

    /**
     * Ensure the selected plan is active and the role is allowed on that plan.
     *
     * Returns the active plan when one was found, so it is not queried again.
     *
     * @param  array<string, string>  $input
     */
    private function validatePlanAndRole(LaravelValidator $validator, array $input): ?Plan
    {
        $planSlug = $input['plan'] ?? null;

        if (! is_string($planSlug) || $planSlug === '') {
            return null;
        }

        $plan = Plan::query()
            ->where('slug', $planSlug)
            ->where('is_active', true)
            ->first();

        if ($plan === null) {
            $validator->errors()->add('plan', 'The selected plan is not available.');

            return null;
        }

        $roleValue = $input['role'] ?? null;
        $roleValue = is_string($roleValue) ? $roleValue : '';

        if ($plan->isSolo()) {
            if ($roleValue !== '' && $roleValue !== UserRole::Owner->value) {
                $validator->errors()->add('role', 'The Owner role is required on the Solo plan.');
            }

            return $plan;
        }

        if ($roleValue === '') {
            $validator->errors()->add('role', sprintf('Please select a role for the %s plan.', $plan->name));

            return $plan;
        }

        $role = UserRole::tryFrom($roleValue);

        if ($role === null || ! $plan->allowsRole($role)) {
            $validator->errors()->add(
                'role',
                sprintf('The selected role is not allowed on the %s plan.', $plan->name),
            );
        }

        return $plan;
    }
}
