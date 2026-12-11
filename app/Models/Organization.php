<?php

namespace App\Models;

use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string|null $detractor_webhook_url
 * @property string|null $detractor_webhook_secret
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'detractor_webhook_url', 'detractor_webhook_secret'])]
#[Hidden(['detractor_webhook_secret'])]
class Organization extends Model
{
    /** @use HasFactory<OrganizationFactory> */
    use HasFactory;

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<Collector, $this>
     */
    public function collectors(): HasMany
    {
        return $this->hasMany(Collector::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'detractor_webhook_secret' => 'encrypted',
        ];
    }
}
