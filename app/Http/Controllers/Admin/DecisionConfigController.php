<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VersionStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DecisionConfig;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DecisionConfigController extends Controller
{
    /**
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'threshold' => ['required', 'integer', 'between:6,24'],
            'tolerance' => ['required', 'integer', 'between:0,18'],
            'note' => ['required', 'string', 'max:255'],
        ]);
        $rulesVersion = DecisionConfig::active()->rules_version;
        $key = "{$rulesVersion}/T{$request->integer('threshold')}/D{$request->integer('tolerance')}";

        if (DecisionConfig::query()->where('config_key', $key)->exists()) {
            throw ValidationException::withMessages(['threshold' => 'Kombinasi T dan D ini sudah ada.']);
        }

        DecisionConfig::query()->create([...$validated, 'config_key' => $key, 'rules_version' => $rulesVersion, 'status' => VersionStatus::Draft]);

        return back()->with('status', 'Parameter disimpan. Aktifkan jika sudah disetujui.');
    }

    public function activate(Request $request, DecisionConfig $config): RedirectResponse
    {
        $config->activate($request->user());
        AuditLog::record('config.activated', ['parameter' => $config->config_key]);

        return back()->with('status', "Parameter T={$config->threshold}, D={$config->tolerance} dipakai kuesioner yang diaktifkan mulai sekarang.");
    }
}
