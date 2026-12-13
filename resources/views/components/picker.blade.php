@once
    <style>
        .fm-picker-field {
            display: flex;
            flex-direction: column;
            gap: .5rem;
        }

        .fm-picker-field .fm-picker-label {
            font-size: .875rem;
            font-weight: 600;
            margin-bottom: 0;
        }

        .fm-picker-field .fm-picker-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-start;
            gap: .5rem;
        }

        .fm-picker-field .fm-picker-button {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            padding: .45rem .85rem;
            border: 0;
            border-radius: .375rem;
            background: #435ebe;
            color: #fff;
            font-size: .875rem;
            line-height: 1.4;
            cursor: pointer;
        }

        .fm-picker-field .fm-picker-button:hover {
            background: #34499a;
        }

        .fm-picker-field .fm-picker-input {
            flex: 1 1 220px;
            min-width: 0;
            padding: .375rem .6rem;
            border: 1px solid #ced4da;
            border-radius: .375rem;
            background: #fff;
            color: #212529;
            font-size: .875rem;
        }

        .fm-picker-field .fm-picker-preview {
            display: flex;
            flex-wrap: wrap;
            gap: .5rem;
            min-height: 56px;
            padding: .5rem;
            border: 1px solid #dee2e6;
            border-radius: .375rem;
            background: #f8f9fa;
        }

        .fm-picker-field .fm-picker-preview.d-none {
            display: none !important;
        }

        .fm-picker-field .fm-picker-preview img {
            width: 96px;
            height: 72px;
            object-fit: cover;
            border-radius: .375rem;
            border: 1px solid #dee2e6;
        }

        .fm-picker-field .fm-picker-preview a {
            font-size: .82rem;
            word-break: break-all;
        }

        .fm-picker-field .fm-picker-empty {
            color: #6c757d;
            font-size: .8rem;
        }
    </style>
@endonce

<div class="fm-picker-field">
    @if ($label)
        <label class="fm-picker-label" for="{{ $inputId }}">{{ $label }}</label>
    @endif

    <div class="fm-picker-actions">
        <button type="button" class="fm-picker-button" data-fm-picker data-input="{{ $inputId }}"
            data-holder="{{ $holderId }}" data-multiple="{{ $multiple ? '1' : '0' }}"
            data-extensions="{{ $extensionsString }}" @if ($max) data-max="{{ $max }}" @endif>
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor"
                viewBox="0 0 16 16" aria-hidden="true">
                <path
                    d="M6.002 5.5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0z" />
                <path
                    d="M2.002 1a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V3a2 2 0 0 0-2-2h-12zm12 1a1 1 0 0 1 1 1v6.5l-3.777-1.947a.5.5 0 0 0-.577.093l-3.71 3.71-2.66-1.772a.5.5 0 0 0-.63.062L1.002 12V3a1 1 0 0 1 1-1h12z" />
            </svg>
            {{ $buttonLabel }}
        </button>

        @if ($showInput)
            <input id="{{ $inputId }}" name="{{ $name }}" value="{{ $displayValue }}" readonly
                {{ $attributes->except(['id', 'name', 'value', 'type'])->merge(['class' => 'fm-picker-input']) }}>
        @else
            <input id="{{ $inputId }}" name="{{ $name }}" value="{{ $displayValue }}" type="hidden">
        @endif
    </div>

    <div id="{{ $holderId }}" data-preview="compact"
        class="fm-picker-preview {{ $preview ? '' : 'd-none' }}">
        @forelse ($previewUrls as $url)
            @if ($isImage($url))
                <img src="{{ $url }}" alt="">
            @else
                <a href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ $url }}</a>
            @endif
        @empty
            <span class="fm-picker-empty">{{ $placeholder }}</span>
        @endforelse
    </div>
</div>

@once
    @fileManagerPickerScripts
@endonce
