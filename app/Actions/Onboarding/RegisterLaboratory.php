<?php

namespace App\Actions\Onboarding;

use App\Actions\Catalog\ApplyStarterCatalog;
use App\Enums\TenantStatus;
use App\Enums\UserRole;
use App\Exceptions\Domain\PlanRoleNotAllowedException;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Numbering\DocumentNumberGenerator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RegisterLaboratory
{
    public function __construct(
        private readonly ApplyStarterCatalog $applyStarterCatalog,
        private readonly DocumentNumberGenerator $documentNumbers,
    ) {}

    /**
     * Create a laboratory workspace and its owner account in one transaction.
     *
     * @throws ValidationException
     */
    public function handle(
        string $laboratoryName,
        string $ownerName,
        string $email,
        string $password,
        Plan $plan,
        UserRole $role,
    ): User {
        if (! $plan->allowsRole($role)) {
            throw PlanRoleNotAllowedException::forRole($role);
        }

        $slug = Str::slug($laboratoryName);

        try {
            return DB::transaction(function () use ($laboratoryName, $ownerName, $email, $password, $plan, $role, $slug): User {
                $tenant = Tenant::query()->create([
                    'plan_id' => $plan->id,
                    'name' => $laboratoryName,
                    'slug' => $slug,
                    'email' => $email,
                    'plan_started_at' => now(),
                    'status' => TenantStatus::Active,
                ]);

                $user = new User;
                $user->name = $ownerName;
                $user->email = $email;
                $user->password = $password;
                $user->tenant_id = $tenant->id;
                $user->is_platform_admin = false;
                $user->role = $role;
                $user->is_owner = true;
                $user->is_active = true;
                $user->save();

                $this->applyStarterCatalog->handle($tenant, $user);
                $this->documentNumbers->createSequences($tenant);

                return $user;
            });
        } catch (UniqueConstraintViolationException $exception) {
            if (Tenant::query()->where('slug', $slug)->exists()) {
                throw ValidationException::withMessages([
                    'laboratory_name' => 'A laboratory with this name already exists. Please choose a different name.',
                ]);
            }

            if (User::query()->where('email', $email)->exists()) {
                throw ValidationException::withMessages([
                    'email' => 'An account with this email address already exists.',
                ]);
            }

            throw $exception;
        }
    }
}
