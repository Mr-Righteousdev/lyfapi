<?php

namespace App\Casts;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;

/**
 * The phone sends UTC ("…Z"); store it as Kampala wall time like everything else, so days and months line up.
 * Serialises back as UTC ISO-8601.
 *
 * @implements CastsAttributes<CarbonImmutable|null, mixed>
 */
class LocalDateTime implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?CarbonImmutable
    {
        return $value === null ? null : CarbonImmutable::parse($value, config('app.timezone'));
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : Date::parse($value)->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
    }

    /** @param array<string, mixed> $attributes */
    public function serialize(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : CarbonImmutable::parse($value, config('app.timezone'))->toJSON();
    }
}
