<?php

use App\Models\Setting;

if (! function_exists('app_setting')) {
    /** `app_name` / `assistant_name`: a rename from Settings (H-03) wins over config/lifeos.php. */
    function app_setting(string $key): mixed
    {
        return Setting::get("lifeos.{$key}", config("lifeos.{$key}"));
    }
}
