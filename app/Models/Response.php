<?php

namespace App\Models;

use App\Jobs\SendDetractorWebhook;
use Database\Factories\ResponseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $collector_id
 * @property int|null $attendant_id
 * @property int $score
 * @property string|null $comment
 * @property string|null $source
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['collector_id', 'attendant_id', 'score', 'comment', 'source'])]
class Response extends Model
{
    /** @use HasFactory<ResponseFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::created(function (Response $response): void {
            if ($response->score > 6) {
                return;
            }

            $response->loadMissing('collector.organization');

            /** @var Collector|null $collector */
            $collector = $response->collector;

            /** @var Organization|null $organization */
            $organization = $collector?->organization;

            if (! empty($organization->detractor_webhook_url)) {
                SendDetractorWebhook::dispatch($response->id);
            }
        });
    }

    /**
     * @return BelongsTo<Collector, $this>
     */
    public function collector(): BelongsTo
    {
        return $this->belongsTo(Collector::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function attendant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'attendant_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'score' => 'integer',
        ];
    }
}
