<?php

namespace App\Http\Requests\Settings;

use App\Concerns\PasswordValidationRules;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ProfileDeleteRequest extends FormRequest
{
    use PasswordValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'password' => $this->currentPasswordRules(),
        ];
    }

    /**
     * Keep the audit trail intact: users who appear in it are deactivated, not deleted.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var User $user */
                $user = $this->user();

                if ($user->isPlatformAdmin()) {
                    $validator->errors()->add('password', __('Platform administrator accounts cannot be deleted from settings.'));

                    return;
                }

                if ($user->auditLogs()->exists()) {
                    $validator->errors()->add('password', __('Your account appears in the laboratory audit trail and cannot be deleted. Ask an owner or manager to deactivate it instead.'));
                }
            },
        ];
    }
}
