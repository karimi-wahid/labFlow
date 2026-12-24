<?php

namespace App\Http\Requests\Settings;

use App\Enums\Permission;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class LaboratoryProfileUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User
            && $user->hasPermission(Permission::LabSettingsManage);
    }

    /**
     * Largest accepted logo or signature, in pixels per side. Larger images can
     * exhaust memory when a PDF engine decodes them.
     */
    public const int MAX_IMAGE_DIMENSION = 2000;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:65535'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'report_footer' => ['nullable', 'string', 'max:65535'],
            'pathologist_name' => ['nullable', 'string', 'max:255'],
            'pathologist_title' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', ...$this->brandingImageRules()],
            'signature' => ['nullable', ...$this->brandingImageRules()],
            'remove_logo' => ['sometimes', 'boolean'],
            'remove_signature' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * The validated profile fields that may be written to the tenant.
     *
     * Only fields present in the request are returned, so a partial update
     * leaves omitted fields untouched.
     *
     * @return array<string, mixed>
     */
    public function profileAttributes(): array
    {
        return array_intersect_key($this->validated(), array_flip([
            'name',
            'phone',
            'address',
            'email',
            'report_footer',
            'pathologist_name',
            'pathologist_title',
        ]));
    }

    /**
     * @return array<int, string>
     */
    private function brandingImageRules(): array
    {
        return [
            'image',
            'mimes:jpg,jpeg,png,webp',
            'max:2048',
            sprintf('dimensions:max_width=%1$d,max_height=%1$d', self::MAX_IMAGE_DIMENSION),
        ];
    }

    public function logo(): ?UploadedFile
    {
        return $this->uploadedFile('logo');
    }

    public function signature(): ?UploadedFile
    {
        return $this->uploadedFile('signature');
    }

    private function uploadedFile(string $key): ?UploadedFile
    {
        $file = $this->file($key);

        return $file instanceof UploadedFile ? $file : null;
    }
}
