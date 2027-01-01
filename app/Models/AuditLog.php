<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

#[Fillable(['user_id', 'actor_role', 'event', 'questionnaire_id', 'response_session_id', 'details'])]
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    public const EVENTS = [
        'export.created' => 'Ekspor data riset',
        'archive.exported' => 'Ekspor arsip 1.0',
        'archive.identity' => 'Membuka identitas arsip 1.0',
        'identity.viewed' => 'Membuka identitas responden',
        'session.reopened' => 'Membuka ulang pengisian',
        'questionnaire.status' => 'Mengubah status kuesioner',
        'questionnaire.deleted' => 'Menghapus kuesioner',
        'member.added' => 'Menambah anggota tim',
        'member.removed' => 'Mengeluarkan anggota tim',
        'institution.merged' => 'Menggabungkan sekolah/kampus',
        'instrument.released' => 'Merilis versi instrumen',
        'instrument.main' => 'Mengubah izin data utama',
        'config.activated' => 'Mengaktifkan parameter T/D',
        'account.access' => 'Mengubah akses akun',
        'role.saved' => 'Mengubah role',
    ];

    /**
     * Record an action. Never pass names, student numbers, or emails in the details.
     *
     * @param  array<string, scalar|null>  $details
     */
    public static function record(string $event, array $details = [], ?Questionnaire $questionnaire = null, ?ResponseSession $session = null): void
    {
        $user = Auth::user();

        self::query()->create([
            'user_id' => $user?->id,
            'actor_role' => $user?->role->name,
            'event' => $event,
            'questionnaire_id' => $questionnaire?->id,
            'response_session_id' => $session?->id,
            'details' => $details,
        ]);
    }

    public function label(): string
    {
        return self::EVENTS[$this->event] ?? $this->event;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Questionnaire, $this>
     */
    public function questionnaire(): BelongsTo
    {
        return $this->belongsTo(Questionnaire::class);
    }

    /**
     * @return BelongsTo<ResponseSession, $this>
     */
    public function responseSession(): BelongsTo
    {
        return $this->belongsTo(ResponseSession::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'details' => 'array',
        ];
    }
}
