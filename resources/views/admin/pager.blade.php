<div class="heading">
    @if($pages->previousPageUrl())<a href="{{ $pages->previousPageUrl() }}">&larr; Sebelumnya</a>@endif
    @if($pages->nextPageUrl())<a href="{{ $pages->nextPageUrl() }}">Berikutnya &rarr;</a>@endif
</div>
