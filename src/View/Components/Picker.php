<?php

namespace Ganadev\FileManager\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\View\Component;

class Picker extends Component
{
    public string $inputId;

    public string $holderId;

    public string $extensionsString;

    public string $displayValue;

    /**
     * @var array<int, string>
     */
    public array $previewUrls;

    /**
     * @param  array<int, string>|string  $extensions
     */
    public function __construct(
        public string $name,
        public ?string $id = null,
        public ?string $value = null,
        public bool $multiple = false,
        public array|string $extensions = [],
        public ?int $max = null,
        public ?string $label = null,
        public bool $preview = true,
        public bool $showInput = true,
        public string $buttonLabel = 'Choose',
        public string $placeholder = 'Belum ada file dipilih.',
    ) {
        $base = $id ?: 'fm-picker-'.Str::slug($name).'-'.Str::lower(Str::random(6));

        $this->inputId = $base.'-input';
        $this->holderId = $base.'-preview';
        $this->displayValue = (string) ($value ?? '');
        $this->previewUrls = array_values(array_filter(array_map(
            static fn (string $url): string => trim($url),
            explode(',', $this->displayValue),
        )));

        $extensions = is_array($extensions) ? $extensions : explode(',', $extensions);
        $extensions = array_values(array_filter(array_map(
            static fn (string $extension): string => strtolower(trim($extension, " \t\n\r\0\x0B.")),
            $extensions,
        )));

        if ($extensions === []) {
            $extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'];
        }

        $this->extensionsString = implode(',', $extensions);
    }

    public function isImage(string $url): bool
    {
        $path = parse_url($url, PHP_URL_PATH) ?: $url;
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'], true);
    }

    public function render(): View
    {
        return view('file-manager::components.picker');
    }
}
