<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $fillable = ['user_id', 'action', 'subject_type', 'subject_id', 'subject_label', 'changes', 'ip_address'];

    protected function casts(): array
    {
        return ['changes' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Record an admin action. Never pass passwords, secrets, tokens, or customer
     * contact details in $changes.
     *
     * @param  array<string, mixed>  $changes
     */
    public static function record(string $action, ?Model $subject = null, ?string $label = null, array $changes = []): self
    {
        return static::query()->create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'subject_label' => $label,
            'changes' => $changes ?: null,
            'ip_address' => request()->ip(),
        ]);
    }
}
