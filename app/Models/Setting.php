<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/** Key/value settings that can change at runtime. Secret keys are stored encrypted. */
#[Unguarded]
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    public const SECRET = ['nia.api_key'];

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = static::find($key)?->value;

        if ($value === null) {
            return $default;
        }

        return in_array($key, self::SECRET, true) ? Crypt::decryptString($value) : json_decode($value, true);
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], [
            'value' => $value === null ? null : (in_array($key, self::SECRET, true) ? Crypt::encryptString((string) $value) : json_encode($value)),
        ]);
    }
}
