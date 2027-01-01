<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Questionnaire;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class QuestionnaireMemberController extends Controller
{
    /**
     * @throws ValidationException
     */
    public function store(Request $request, Questionnaire $questionnaire): RedirectResponse
    {
        Gate::authorize('manageTeam', $questionnaire);

        $validated = $request->validate(['email' => ['required', 'string', 'email']]);
        $member = User::query()
            ->where('email', Str::lower($validated['email']))
            ->whereNotNull('approved_at')
            ->whereKeyNot($questionnaire->owner_id)
            ->first();

        if (! $member) {
            throw ValidationException::withMessages(['email' => 'Tidak ada pengguna aktif lain dengan email itu.']);
        }

        $questionnaire->members()->syncWithoutDetaching([$member->id]);
        AuditLog::record('member.added', ['user_id' => $member->id], $questionnaire);

        return back()->with('status', "{$member->name} sekarang ikut mengelola kuesioner ini.");
    }

    public function destroy(Questionnaire $questionnaire, User $member): RedirectResponse
    {
        Gate::authorize('manageTeam', $questionnaire);

        $questionnaire->members()->detach($member);
        AuditLog::record('member.removed', ['user_id' => $member->id], $questionnaire);

        return back()->with('status', "{$member->name} dikeluarkan dari kuesioner ini.");
    }
}
