@once
    <style>
        .fm-pager {
            display: flex;
            align-items: center;
            gap: .22rem;
        }

        .fm-page-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 28px;
            height: 28px;
            padding: 0 .38rem;
            border: 1px solid #e6e9f2;
            border-radius: 7px;
            background: #fff;
            color: #6b7488;
            font-size: .72rem;
            font-weight: 500;
            line-height: 1;
            text-decoration: none;
        }

        .fm-page-btn:hover {
            border-color: #dbe2f7;
            background: #eef1fb;
            color: #435ebe;
            text-decoration: none;
        }

        .fm-page-btn.is-active {
            border-color: #435ebe;
            background: #435ebe;
            color: #fff;
        }

        .fm-page-btn.is-disabled {
            opacity: .45;
            pointer-events: none;
        }

        .fm-page-dots {
            padding: 0 .15rem;
            color: #6b7488;
            font-size: .72rem;
        }

        .fm-pager-info {
            color: #6b7488;
            font-size: .72rem;
            white-space: nowrap;
        }
    </style>
@endonce

@if ($paginator->hasPages())
    <nav class="fm-pager" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="fm-page-btn is-disabled" aria-disabled="true" aria-label="Halaman sebelumnya">
                <i class="bi bi-chevron-left"></i>
            </span>
        @else
            <a class="fm-page-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev"
                aria-label="Halaman sebelumnya">
                <i class="bi bi-chevron-left"></i>
            </a>
        @endif

        <div class="fm-pager-numbers d-none d-md-flex">
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="fm-page-dots">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="fm-page-btn is-active" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="fm-page-btn" href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
        </div>

        <span class="fm-pager-info d-md-none">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a class="fm-page-btn" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">
                <i class="bi bi-chevron-right"></i>
            </a>
        @else
            <span class="fm-page-btn is-disabled" aria-disabled="true" aria-label="Halaman berikutnya">
                <i class="bi bi-chevron-right"></i>
            </span>
        @endif
    </nav>
@endif
