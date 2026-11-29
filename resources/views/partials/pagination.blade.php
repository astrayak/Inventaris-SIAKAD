@if ($paginator->hasPages())
    <div class="pager">
        <span>
            Menampilkan {{ $paginator->firstItem() }}-{{ $paginator->lastItem() }}
            dari {{ $paginator->total() }}
        </span>

        <nav aria-label="Navigasi halaman">
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="is-disabled"><span>{{ $element }}</span></span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="is-current" aria-current="page"><span>{{ $page }}</span></span>
                        @else
                            <a href="{{ $url }}" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
        </nav>
    </div>
@endif
