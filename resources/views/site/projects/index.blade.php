<x-layouts.app :title="$active?->name">

    @php
        // Pembuka Home: tagline sebagai judul, lalu satu kalimat deskripsi ("Home intro" bila diisi, jika tidak kalimat
        // pertama deskripsi perusahaan). Hanya di Home polos.
        $isHome = $active === null && $loadedPages === 1 && $offset === 0;
        $headline = $isHome ? $site['tagline'] : null;
        $intro = $isHome
            ? ($site['home_intro'] ?: (preg_split('/(?<=[.!?])\s+/', trim((string) $site['company_description']), 2)[0] ?? null))
            : null;
    @endphp

    @if ($headline)
        <h1 class="container-page pt-10 text-h1 font-medium leading-[1.15] tracking-[-0.02em] md:pt-12">{{ $headline }}</h1>
    @else
        <h1 class="sr-only">Projects{{ $active ? ' — '.$active->name : '' }}</h1>
    @endif

    @if ($intro)
        <section class="container-page {{ $headline ? 'mt-4' : 'pt-10 md:pt-12' }}" aria-label="Introduction">
            <x-prose :text="$intro" class="max-w-[68ch] text-small text-ink-muted" />
        </section>
    @endif

    {{-- Setiap proyek satu bingkai penuh lebar dengan carousel fotonya sendiri. --}}
    <div id="project-grid"
         class="flex flex-col gap-y-16 pb-12 {{ $headline || $intro ? 'mt-8 md:mt-10' : 'pt-8' }} md:gap-y-24 md:pb-16"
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
