<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'updated_by'];

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Fetch multiple setting values safely without failing prior to migration.
     *
     * @param  array<int, string>  $keys
     * @return array<string, string|null>
     */
    public static function getMany(array $keys): array
    {
        try {
            return static::query()
                ->whereIn('key', $keys)
                ->pluck('value', 'key')
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    public static function putValue(string $key, ?string $value, ?User $actor = null): self
    {
        return static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'updated_by' => $actor?->id],
        );
    }
}
