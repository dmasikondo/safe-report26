<?php

namespace App\Models;

use App\Enums\IntegrityRecordTypeEnum;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * One link in the tamper-evident chain. Seals are only ever appended by
 * IntegrityChain; the application never changes or deletes one.
 */
#[Fillable(['sequence', 'record_type', 'record_id', 'report_id', 'content_hash', 'previous_hash', 'hash', 'sealed_at'])]
class IntegritySeal extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'record_type' => IntegrityRecordTypeEnum::class,
            'record_id' => 'integer',
            'report_id' => 'integer',
            'sealed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn (): never => throw new LogicException('Integrity seals cannot be changed.'));
        static::deleting(fn (): never => throw new LogicException('Integrity seals cannot be deleted.'));
    }

    /**
     * The first 16 characters of the hash in groups of four, e.g. 3F9A-1C22-07BD-E415.
     * Short enough to write down, long enough that a forged chain will not match it.
     */
    public function receiptCode(): string
    {
        return implode('-', str_split(strtoupper(substr($this->hash, 0, 16)), 4));
    }
}
