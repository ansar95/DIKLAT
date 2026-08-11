<?php

if (! function_exists('diklat_brand')) {
    function diklat_brand(string $key, mixed $default = null): mixed
    {
        return config('diklat.brand.'.$key, $default);
    }
}

if (! function_exists('diklat_module_enabled')) {
    function diklat_module_enabled(string $module): bool
    {
        return (bool) config('diklat.modules.'.$module, false);
    }
}
