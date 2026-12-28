<x-layouts.app :title="$active?->name">

    <h1 class="sr-only">Projects{{ $active ? ' — '.$active->name : '' }}</h1>

    @php
        // Deskripsi singkat: isian "Home intro" bila ada; jika tidak, paragraf pertama deskripsi perusahaan.
        $intro = $site['home_intro'] ?: \Illuminate\Support\Str::limit(trim(preg_split('/\R{2,}/', trim((string) $site['company_description']))[0] ?? ''), 360);
    @endphp
    @if ($intro && $active === null && $loadedPages === 1 && $offset === 0)
        <section class="container-page py-10 md:py-14" aria-label="Introduction">
            <x-prose :text="$intro" class="max-w-[68ch] text-lead md:ml-[25%]" />
        </section>
    @endif

    {{-- Setiap proyek satu bingkai penuh lebar dengan carousel fotonya sendiri. --}}
    <div id="project-grid"
         class="flex flex-col gap-y-14 pb-12 {{ $intro && $active === null && $loadedPages === 1 && $offset === 0 ? '' : 'pt-8' }} md:gap-y-20 md:pb-16"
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
