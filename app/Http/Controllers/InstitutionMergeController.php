<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Institution;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class InstitutionMergeController extends Controller
{
    /**
     * Move every questionnaire to another institution and remove this duplicate.
     */
    public function store(Request $request, Institution $institution): RedirectResponse
    {
        Gate::authorize('merge', $institution);

        $validated = $request->validate([
            'target_id' => ['required', 'integer', Rule::exists(Institution::class, 'id')->whereNot('id', $institution->id)],
        ]);
        $target = Institution::query()->findOrFail($validated['target_id']);

        DB::transaction(function () use ($institution, $target): void {
            $institution->questionnaires()->update(['institution_id' => $target->id]);
            $institution->delete();
            AuditLog::record('institution.merged', ['dari' => $institution->name, 'ke' => $target->name]);
        });

        return redirect()->route('institutions.index')->with('status', "{$institution->name} digabungkan ke {$target->name}.");
    }
}
