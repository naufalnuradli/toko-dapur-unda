@if ($paginator->total() > 0)
    <nav class="du-pagination-nav" aria-label="Navigasi halaman">
        <p class="du-pagination-info">
            Menampilkan <strong>{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</strong> dari <strong>{{ $paginator->total() }}</strong> {{ $itemLabel ?? 'pesanan' }}
        </p>

        @if ($paginator->hasPages())
            <ul class="du-pagination-list">
                @if ($paginator->onFirstPage())
                    <li class="du-page-item disabled" aria-disabled="true">
                        <span class="du-page-link" aria-disabled="true" aria-label="Halaman sebelumnya">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m15 18-6-6 6-6"/>
                            </svg>
                        </span>
                    </li>
                @else
                    <li class="du-page-item">
                        <a class="du-page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m15 18-6-6 6-6"/>
                            </svg>
                        </a>
                    </li>
                @endif

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <li class="du-page-item disabled" aria-disabled="true">
                            <span class="du-page-link">{{ $element }}</span>
                        </li>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <li class="du-page-item active" aria-current="page">
                                    <span class="du-page-link">{{ $page }}</span>
                                </li>
                            @else
                                <li class="du-page-item">
                                    <a class="du-page-link" href="{{ $url }}">{{ $page }}</a>
                                </li>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <li class="du-page-item">
                        <a class="du-page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m9 18 6-6-6-6"/>
                            </svg>
                        </a>
                    </li>
                @else
                    <li class="du-page-item disabled" aria-disabled="true">
                        <span class="du-page-link" aria-disabled="true" aria-label="Halaman berikutnya">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m9 18 6-6-6-6"/>
                            </svg>
                        </span>
                    </li>
                @endif
            </ul>
        @endif
    </nav>
@endif
