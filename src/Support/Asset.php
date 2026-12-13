<?php

namespace Ganadev\FileManager\Support;

class Asset
{
    public static function url(string $path): string
    {
        $base = trim((string) config('file-manager.asset_path', 'vendor/file-manager'), '/');
        $path = ltrim($path, '/');
        $published = public_path($base.'/'.$path);
        $version = is_file($published)
            ? (string) filemtime($published)
            : trim((string) config('file-manager.asset_version', '1'));

        $url = asset($base.'/'.$path);

        return $version === '' ? $url : $url.'?v='.rawurlencode($version);
    }

    public static function vendorStyles(): string
    {
        return '<link rel="stylesheet" href="'.self::url('assets/vendor.css').'">';
    }

    public static function managerStyles(): string
    {
        return '<link rel="stylesheet" href="'.self::url('assets/file-manager.css').'">';
    }

    public static function styles(?bool $vendor = null): string
    {
        $vendor ??= (bool) config('file-manager.load_vendor_assets', true);

        $tags = [];

        if ($vendor) {
            $tags[] = self::vendorStyles();
        }

        $tags[] = self::managerStyles();

        return implode("\n", $tags);
    }

    public static function vendorScripts(): string
    {
        return '<script type="module" src="'.self::url('vendor.js').'"></script>';
    }

    public static function managerScripts(): string
    {
        return '<script type="module" src="'.self::url('file-manager.js').'"></script>';
    }

    public static function scripts(?bool $vendor = null): string
    {
        $vendor ??= (bool) config('file-manager.load_vendor_assets', true);

        $tags = [];

        if ($vendor) {
            $tags[] = self::vendorScripts();
        }

        $tags[] = self::managerScripts();

        return implode("\n", $tags);
    }

    public static function pickerConfig(): string
    {
        $routeName = config('file-manager.route_name', 'admin.file-manager');
        $browseUrl = route($routeName.'.browse');

        return '<script>window.FileManagerPickerConfig = { browseUrl: '.json_encode($browseUrl, JSON_UNESCAPED_SLASHES).' };</script>';
    }

    public static function pickerScripts(): string
    {
        return self::pickerConfig()."\n"
            .'<script type="module" src="'.self::url('picker.js').'"></script>';
    }
}
