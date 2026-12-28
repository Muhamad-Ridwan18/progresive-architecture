<x-layouts.app :title="$active?->name">

    {{-- Carousel penuh lebar dari proyek pilihan (Home polos saja), lalu deskripsi singkat. --}}
    @if ($slides->isNotEmpty())
        <section data-carousel class="group relative" aria-roledescription="carousel" aria-label="Featured projects">
            <div data-carousel-track class="flex snap-x snap-mandatory overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                @foreach ($slides as $i => $slide)
                    <div data-carousel-slide class="relative aspect-[4/3] w-full shrink-0 basis-full snap-center bg-bg-soft md:aspect-[16/7]"
                         role="group" aria-roledescription="slide" aria-label="{{ $i + 1 }} of {{ $slides->count() }}">
                        <a href="{{ $slide->url() }}" class="block h-full w-full">
                            <x-responsive-image :usage="$slide->cover" :alt="$slide->name" sizes="100vw" cover :eager="$i === 0" />
                            <span class="pointer-events-none absolute inset-x-0 bottom-0 px-4 pb-6 pt-24 text-white md:px-10 md:pb-8"
                                  style="background:linear-gradient(to top, rgb(0 0 0 / .55), transparent)">
                                <span class="block text-small font-medium uppercase tracking-[0.08em]">{{ $slide->name }}</span>
                                @if ($slide->year || $slide->location)
                                    <span class="mt-1 block text-label uppercase tracking-[0.08em] opacity-80">
                                        @if ($slide->year){{ $slide->year }}@endif{{ $slide->location ? ' – '.$slide->location : '' }}
                                    </span>
                                @endif
                            </span>
                        </a>
                    </div>
                @endforeach
            </div>

            @if ($slides->count() > 1)
                {{-- Kontrol hanya muncul saat JavaScript aktif (tanpa itu carousel tetap dapat digeser). --}}
                <button type="button" data-carousel-prev aria-label="Previous project"
                        class="absolute left-3 top-1/2 hidden size-11 -translate-y-1/2 items-center justify-center bg-white/85 text-ink hover:bg-white group-data-[ready=true]:flex md:left-6">
                    <span aria-hidden="true">&larr;</span>
                </button>
                <button type="button" data-carousel-next aria-label="Next project"
                        class="absolute right-3 top-1/2 hidden size-11 -translate-y-1/2 items-center justify-center bg-white/85 text-ink hover:bg-white group-data-[ready=true]:flex md:right-6">
                    <span aria-hidden="true">&rarr;</span>
                </button>
                <div class="absolute bottom-4 right-4 hidden gap-2 group-data-[ready=true]:flex md:bottom-6 md:right-10">
                    @foreach ($slides as $i => $slide)
                        <button type="button" data-carousel-dot aria-label="Go to slide {{ $i + 1 }}" aria-current="{{ $i === 0 ? 'true' : 'false' }}"
                                class="size-2 bg-white/50 aria-[current=true]:bg-white"></button>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    @php
        // Deskripsi singkat: isian "Home intro" bila ada; jika tidak, paragraf pertama deskripsi perusahaan.
        $intro = $site['home_intro'] ?: \Illuminate\Support\Str::limit(trim(preg_split('/\R{2,}/', trim((string) $site['company_description']))[0] ?? ''), 360);
    @endphp
    @if ($intro && $active === null && $loadedPages === 1 && $offset === 0)
        <section class="container-page mt-10 md:mt-14" aria-label="Introduction">
            <x-prose :text="$intro" class="max-w-[68ch] text-lead md:ml-[25%]" />
        </section>
    @endif

    <div class="container-page">
        <h1 class="sr-only">Projects{{ $active ? ' — '.$active->name : '' }}</h1>

        <div id="project-grid"
             class="grid grid-cols-1 gap-x-6 gap-y-12 py-10 md:grid-cols-12 md:gap-y-14 md:py-12"
             data-loaded-pages="{{ $loadedPages }}"
             data-category="{{ $active?->slug }}">
            @include('site.projects._items')
        </div>

        {{-- Kerangka pemuatan untuk infinite scroll dan pergantian kategori (dipakai js/projects.js). --}}
        <template id="project-skeleton">@include('site.projects._skeleton')</template>

        {{-- Fallback tanpa JavaScript (SRS FR-FE-020). Disembunyikan saat JavaScript aktif. --}}
        @if ($prevUrl || $nextUrl)
            <nav class="pagination-fallback flex justify-between border-t border-line py-6" aria-label="Pagination">
                <span>@if ($prevUrl)<a href="{{ $prevUrl }}" class="label hover:underline">&larr; Newer</a>@endif</span>
                <span>@if ($nextUrl)<a href="{{ $nextUrl }}" class="label hover:underline">Older &rarr;</a>@endif</span>
            </nav>
        @endif
    </div>
</x-layouts.app>
