<?php

namespace App\Models;

use App\Enums\AttendantMode;
use App\Enums\CollectorType;
use Database\Factories\CollectorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $organization_id
 * @property string $name
 * @property CollectorType $type
 * @property string $question
 * @property string $color
 * @property AttendantMode $attendant_mode
 * @property int|null $fixed_attendant_id
 * @property string $token
 * @property bool $active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'organization_id',
    'name',
    'type',
    'question',
    'color',
    'attendant_mode',
    'fixed_attendant_id',
    'token',
    'active',
])]
class Collector extends Model
{
    /** @use HasFactory<CollectorFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Collector $collector): void {
            if (empty($collector->token)) {
                $collector->token = Str::random(32);
            }
        });
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function fixedAttendant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fixed_attendant_id');
    }

    /**
     * @return HasMany<Response, $this>
     */
    public function responses(): HasMany
    {
        return $this->hasMany(Response::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => CollectorType::class,
            'attendant_mode' => AttendantMode::class,
            'active' => 'boolean',
        ];
    }
}
