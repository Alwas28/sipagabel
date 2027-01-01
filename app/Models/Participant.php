<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name', 'student_number', 'age', 'email'])]
class Participant extends Model
{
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
            'age' => 'integer',
        ];
    }
}
