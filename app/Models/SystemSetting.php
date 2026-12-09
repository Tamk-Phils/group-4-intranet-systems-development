<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value', 'description'])]
class SystemSetting extends Model
{
    /**
     * Retrieve a setting value with a default fallback.
     */
    public static function getValue(string $key, ?string $default = null): ?string
    {
        return static::query()->where('key', $key)->value('value') ?? $default;
    }

    /**
     * Retrieve a boolean setting value.
     */
    public static function isEnabled(string $key, bool $default = false): bool
    {
        $val = static::getValue($key);

        if ($val === null) {
            return $default;
        }

        return in_array(strtolower($val), ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * Persist or update a setting value.
     */
    public static function setValue(string $key, ?string $value, ?string $description = null): void
    {
        $payload = ['value' => $value];
        if ($description !== null) {
            $payload['description'] = $description;
        }

        static::query()->updateOrCreate(['key' => $key], $payload);
    }
}
