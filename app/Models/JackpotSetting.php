<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JackpotSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'type',
        'description'
    ];

    /**
     * Récupérer une valeur de paramètre
     */
    public static function get(string $key, $default = null)
    {
        $setting = self::where('key', $key)->first();

        if (!$setting) {
            return $default;
        }

        return self::castValue($setting->value, $setting->type);
    }

    /**
     * Définir une valeur de paramètre
     */
    public static function set(string $key, $value, string $type = 'string', string $description = null): self
    {
        return self::updateOrCreate(
            ['key' => $key],
            [
                'value' => (string) $value,
                'type' => $type,
                'description' => $description
            ]
        );
    }

    /**
     * Caster la valeur selon le type
     */
    private static function castValue($value, string $type)
    {
        return match($type) {
            'integer' => (int) $value,
            'boolean' => (bool) $value,
            'float' => (float) $value,
            'json' => json_decode($value, true),
            default => $value
        };
    }
}
