<?php

namespace Ganadev\FileManager\Support;

class FileName
{
    public static function normalizeBase(string $name): string
    {
        $name = trim($name);

        // Remove characters that are invalid or dangerous on common filesystems.
        $name = preg_replace('/[<>:"\/\\\\|?*\x00-\x1F\x7F]+/u', '-', $name) ?? $name;

        if ((bool) config('file-manager.filename_hyphenate', true)) {
            $name = preg_replace('/\s+/u', '-', $name) ?? $name;
        }

        $name = preg_replace('/-{2,}/u', '-', $name) ?? $name;
        $name = trim($name, " .-\t\n\r\0\x0B");

        $max = max(16, (int) config('file-manager.filename_max_length', 180));

        if (mb_strlen($name) > $max) {
            $name = rtrim(mb_substr($name, 0, $max), ' .-');
        }

        if ($name === '' || $name === '.' || $name === '..') {
            return 'file';
        }

        if (in_array(strtoupper($name), ['CON', 'PRN', 'AUX', 'NUL', 'COM1', 'COM2', 'COM3', 'COM4', 'COM5', 'COM6', 'COM7', 'COM8', 'COM9', 'LPT1', 'LPT2', 'LPT3', 'LPT4', 'LPT5', 'LPT6', 'LPT7', 'LPT8', 'LPT9'], true)) {
            $name = '_'.$name;
        }

        return $name;
    }

    public static function base(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $base = $extension !== '' ? substr($name, 0, -strlen($extension) - 1) : $name;

        return self::normalizeBase($base);
    }

    public static function shorten(string $name): string
    {
        if ($name === '') {
            return '';
        }

        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $base = $extension !== '' ? substr($name, 0, -strlen($extension) - 1) : $name;
        $suffix = $extension !== '' ? '.'.$extension : '';

        $start = max(1, (int) config('file-manager.filename_preview_start', 6));
        $end = max(1, (int) config('file-manager.filename_preview_end', 4));

        if (mb_strlen($base) <= $start + $end + 4) {
            return $name;
        }

        return mb_substr($base, 0, $start).'....'.mb_substr($base, -$end).$suffix;
    }
}
