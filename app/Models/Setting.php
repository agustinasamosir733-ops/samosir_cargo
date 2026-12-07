<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'description',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        try {
            $record = static::query()->where('key', $key)->first();

            return $record?->value ?? $default;
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function setValue(string $key, mixed $value, ?string $description = null): self
    {
        return static::query()->updateOrCreate(
            ['key' => $key],
            array_filter([
                'value' => $value !== null ? (string) $value : null,
                'description' => $description,
            ], static fn ($v) => $v !== null)
        );
    }
}
