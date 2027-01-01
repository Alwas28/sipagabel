<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveInstitutionRequest;
use App\Models\Institution;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InstitutionController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Institution::class);

        $search = $request->string('cari')->trim()->toString();

        return view('institutions.index', [
            'institutions' => Institution::query()
                ->withCount('questionnaires')
                ->when($search !== '', fn ($query) => $query->whereLike('name', "%{$search}%"))
                ->orderBy('name')
                ->orderBy('id')
                ->paginate(20)
                ->withQueryString(),
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Institution::class);

        return view('institutions.form', ['institution' => new Institution, 'mergeTargets' => collect()]);
    }

    public function store(SaveInstitutionRequest $request): RedirectResponse
    {
        $institution = new Institution($request->validated());
        $institution->created_by = $request->user()->id;
        $institution->save();

        return redirect()->route('institutions.index')->with('status', "{$institution->name} berhasil ditambahkan.");
    }

    public function edit(Institution $institution): View
    {
        Gate::authorize('update', $institution);

        return view('institutions.form', [
            'institution' => $institution,
            'mergeTargets' => Institution::query()->whereKeyNot($institution->id)->orderBy('name')->get(),
        ]);
    }

    public function update(SaveInstitutionRequest $request, Institution $institution): RedirectResponse
    {
        $institution->update($request->validated());

        return redirect()->route('institutions.index')->with('status', "{$institution->name} berhasil diperbarui.");
    }

    public function destroy(Institution $institution): RedirectResponse
    {
        Gate::authorize('delete', $institution);

        $institution->delete();

        return redirect()->route('institutions.index')->with('status', "{$institution->name} dihapus.");
    }
}
