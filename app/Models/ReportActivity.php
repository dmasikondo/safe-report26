<?php

namespace App\Models;

use App\Casts\EncryptedWithReportKey;
use App\Enums\ReportActivityTypeEnum;
use App\Support\Integrity\IntegrityChain;
use Database\Factories\ReportActivityFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportActivity extends Model
{
    /** @use HasFactory<ReportActivityFactory> */
    use HasFactory;

    protected $fillable = [
        'report_id',
        'user_id',
        'is_automatic',
        'type',
        'from_value',
        'to_value',
        'body',
    ];

    protected function casts(): array
    {
        return [
            'type' => ReportActivityTypeEnum::class,
            'is_automatic' => 'boolean',
            'body' => EncryptedWithReportKey::class,
        ];
    }

    /**
     * Every activity entry is sealed into the integrity chain as it is written.
     */
    protected static function booted(): void
    {
        static::created(fn (ReportActivity $activity): IntegritySeal => app(IntegrityChain::class)->seal($activity));
    }

    // ── Relationships ─────────────────────────────────────────────────────

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
