<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function __invoke(Request $request): View
    {
        $event = $request->string('tindakan')->toString();

        return view('admin.activity-log', [
            'logs' => AuditLog::query()
                ->with(['user', 'questionnaire', 'responseSession'])
                ->when(isset(AuditLog::EVENTS[$event]), fn ($query) => $query->where('event', $event))
                ->latest('id')
                ->paginate(50)
                ->withQueryString(),
            'event' => $event,
        ]);
    }
}
