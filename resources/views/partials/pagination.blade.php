@if($paginator->hasPages())
<nav class="pager" aria-label="Halaman">
    @if(!$paginator->onFirstPage())<a class="btn btn-sm" href="{{ $paginator->previousPageUrl() }}" rel="prev">Sebelumnya</a>@endif
    <span class="muted">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
    @if($paginator->hasMorePages())<a class="btn btn-sm" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya</a>@endif
</nav>
@endif
