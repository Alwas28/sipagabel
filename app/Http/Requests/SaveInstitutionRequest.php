<?php

namespace App\Http\Requests;

use App\Enums\InstitutionType;
use App\Models\Institution;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveInstitutionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $institution = $this->route('institution');

        return $institution
            ? $this->user()->can('update', $institution)
            : $this->user()->can('create', Institution::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique(Institution::class)->where('city', (string) $this->input('city'))->ignore($this->route('institution')),
            ],
            'city' => ['present', 'string', 'max:100'],
            'type' => ['required', Rule::enum(InstitutionType::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['name.unique' => 'Sekolah/kampus ini sudah ada di kota yang sama.'];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->name) ? Str::squish($this->name) : $this->name,
            'city' => is_array($this->city) ? $this->city : Str::squish((string) $this->city),
        ]);
    }
}
