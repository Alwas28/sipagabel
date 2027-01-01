<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\InstrumentVersion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class InstrumentMainDataController extends Controller
{
    /**
     * Allow or stop new questionnaires that collect main research data with this version.
     */
    public function update(Request $request, InstrumentVersion $instrument): RedirectResponse
    {
        Gate::authorize('open-main-data');
        abort_if($instrument->isDraft(), 403);

        $request->validate(['open' => ['required', 'boolean']]);
        $isOpen = $request->boolean('open');

        $instrument->update(['main_opened_at' => $isOpen ? now() : null]);
        AuditLog::record('instrument.main', ['versi' => $instrument->version, 'data_utama' => $isOpen ? 'dibuka' : 'ditutup']);

        return back()->with('status', $isOpen ? 'Data utama dibuka untuk versi ini.' : 'Data utama ditutup untuk kuesioner baru.');
    }
}
