<?php

namespace App\Http\Requests;

use App\Enums\Audience;
use App\Enums\Cohort;
use App\Models\Institution;
use App\Models\InstrumentVersion;
use App\Models\Questionnaire;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveQuestionnaireRequest extends FormRequest
{
    private const MAX_GROUPS = 100;

    public function authorize(): bool
    {
        $questionnaire = $this->questionnaire();

        return $questionnaire
            ? $this->user()->can('update', $questionnaire)
            : $this->user()->can('create', Questionnaire::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $lockable = $this->isLocked() ? 'exclude' : 'required';

        return [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'institution_id' => [$lockable, 'integer', Rule::exists(Institution::class, 'id')],
            'audience' => [$lockable, Rule::enum(Audience::class)],
            'cohort' => [$lockable, Rule::enum(Cohort::class)->except(Cohort::Test)],
            'permission_note' => ['nullable', 'string', 'max:500'],
            'starts_on' => ['nullable', 'date_format:Y-m-d'],
            'ends_on' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('starts_on'), ['after_or_equal:starts_on'])],
            'groups' => ['required', 'string', 'max:10000'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $names = $this->groupNames();

            if ($names->isEmpty() || $names->count() > self::MAX_GROUPS || $names->contains(fn (string $name): bool => Str::length($name) > 100)) {
                $validator->errors()->add('groups', 'Isi 1 sampai '.self::MAX_GROUPS.' kelas/angkatan, masing-masing maksimal 100 karakter.');
            }

            $usedGroups = $this->removedGroups($names)->whereHas('responseSessions')->pluck('name');

            if ($usedGroups->isNotEmpty()) {
                $validator->errors()->add('groups', 'Kelas/angkatan ini sudah dipakai responden dan tidak bisa dihapus: '.$usedGroups->implode(', ').'.');
            }

            $version = $this->questionnaire()?->instrumentVersion ?? InstrumentVersion::active();

            if (! $this->isLocked() && $this->input('cohort') === Cohort::Main->value && ! $version->acceptsMainData()) {
                $validator->errors()->add('cohort', 'Data utama belum dibuka admin untuk versi instrumen ini. Gunakan Pilot dulu.');
            }

            if ($this->questionnaire()?->activated_at && $this->audienceValue() === Audience::Student->value && ! $this->filled('permission_note')) {
                $validator->errors()->add('permission_note', 'Keterangan izin wajib diisi jika respondennya siswa.');
            }
        }];
    }

    public function saveTo(Questionnaire $questionnaire): Questionnaire
    {
        return DB::transaction(function () use ($questionnaire): Questionnaire {
            $questionnaire->fill($this->safe()->except('groups'))->save();

            $names = $this->groupNames();
            $questionnaire->groups()->whereNotIn('name', $names)->delete();
            $names->each(fn (string $name) => $questionnaire->groups()->firstOrCreate(['name' => $name]));

            return $questionnaire;
        });
    }

    /**
     * Who is surveyed and what the data is for cannot change once real answers exist.
     */
    private function isLocked(): bool
    {
        return $this->questionnaire()?->hasSubmissions() ?? false;
    }

    private function audienceValue(): string
    {
        return $this->isLocked() ? $this->questionnaire()->audience->value : (string) $this->input('audience');
    }

    /**
     * @return Collection<int, string>
     */
    private function groupNames(): Collection
    {
        return Str::of($this->string('groups'))
            ->split('/\R/')
            ->map(fn (string $name): string => Str::squish($name))
            ->filter()
            ->unique(fn (string $name): string => Str::lower($name))
            ->values();
    }

    /**
     * @param  Collection<int, string>  $names
     */
    private function removedGroups(Collection $names): mixed
    {
        return ($this->questionnaire() ?? new Questionnaire)->groups()->whereNotIn('name', $names);
    }

    private function questionnaire(): ?Questionnaire
    {
        return $this->route('questionnaire');
    }
}
