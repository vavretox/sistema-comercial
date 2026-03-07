<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    protected $table = 'system_settings';

    protected $guarded = [];

    public static function allAsMap(): array
    {
        return static::query()
            ->orderBy('key')
            ->get()
            ->mapWithKeys(function (self $setting) {
                return [$setting->key => static::decodeValue($setting->value)];
            })
            ->all();
    }

    public static function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            static::query()->updateOrCreate(
                ['key' => (string) $key],
                ['value' => static::encodeValue($value)]
            );
        }
    }

    public static function decodeValue(?string $value): mixed
    {
        if ($value === null || $value === '') {
            return $value;
        }

        $decoded = json_decode($value, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
    }

    public static function encodeValue(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        return (string) $value;
    }
}
