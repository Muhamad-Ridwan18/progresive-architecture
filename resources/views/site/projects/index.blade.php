<x-layouts.app :title="$active?->name">

    <h1 class="sr-only">Projects{{ $active ? ' — '.$active->name : '' }}</h1>

    {{-- Setiap proyek satu bingkai penuh lebar dengan carousel fotonya sendiri. --}}
    <div id="project-grid"
         class="flex flex-col gap-y-16 pb-12 pt-8 md:gap-y-24 md:pb-16"
         data-loaded-pages="{{ $loadedPages }}"
         data-category="{{ $active?->slug }}">
        @include('site.projects._items')
    </div>

    {{-- Kerangka pemuatan untuk infinite scroll dan pergantian kategori (dipakai js/projects.js). --}}
    <template id="project-skeleton">@include('site.projects._skeleton')</template>

    {{-- Fallback tanpa JavaScript (SRS FR-FE-020). Disembunyikan saat JavaScript aktif. --}}
    @if ($prevUrl || $nextUrl)
        <nav class="pagination-fallback container-page flex justify-between border-t border-line py-6" aria-label="Pagination">
            <span>@if ($prevUrl)<a href="{{ $prevUrl }}" class="label hover:underline">&larr; Newer</a>@endif</span>
            <span>@if ($nextUrl)<a href="{{ $nextUrl }}" class="label hover:underline">Older &rarr;</a>@endif</span>
        </nav>
    @endif
</x-layouts.app>
