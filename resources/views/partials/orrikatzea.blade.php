@if ($paginator->hasPages())
<nav class="pag" aria-label="Orrikatzea">
    @if ($paginator->onFirstPage())
        <span class="dis" aria-hidden="true">‹</span>
    @else
        <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Aurrekoa">‹</a>
    @endif
    @foreach ($elements as $element)
        @if (is_string($element))
            <span class="dis">{{ $element }}</span>
        @endif
        @if (is_array($element))
            @foreach ($element as $page => $url)
                @if ($page == $paginator->currentPage())
                    <span aria-current="page">{{ $page }}</span>
                @else
                    <a href="{{ $url }}" aria-label="{{ $page }}. orria">{{ $page }}</a>
                @endif
            @endforeach
        @endif
    @endforeach
    @if ($paginator->hasMorePages())
        <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Hurrengoa">›</a>
    @else
        <span class="dis" aria-hidden="true">›</span>
    @endif
</nav>
@endif
