{{--
    Item daftar proyek, masing-masing satu bingkai penuh lebar berisi carousel foto proyek itu (cover + galeri).
    Dipakai halaman penuh dan sebagai fragmen untuk infinite scroll (permintaan AJAX).
--}}
@use('Illuminate\Support\Str')

@forelse ($items as $i => $p)
    @php
        $slides = $p->carouselPhotos();
        $facts = $p->factList();
        $summary = $p->description ? Str::limit(trim(preg_replace('/\s+/', ' ', $p->description)), 320) : null;
    @endphp

    <article @if (($offset + $i) >= 1) data-reveal @endif style="--d: 0">
        <div data-carousel class="group relative">
            <div data-carousel-track class="flex snap-x snap-mandatory overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                @foreach ($slides as $n => $photo)
                    <div class="aspect-[4/3] max-h-[85svh] w-full shrink-0 basis-full snap-center overflow-hidden bg-bg-soft md:aspect-[5/2]">
                        <a href="{{ $p->url() }}" data-project-link tabindex="-1" class="block h-full w-full">
                            {{-- Foto pertama dipakai transisi cover ke halaman detail (js/interactions.js). --}}
                            <div @if ($n === 0) data-cover @endif class="h-full w-full">
                            <x-responsive-image
                                :usage="$photo"
                                :alt="$photo->alt_text ?: $p->name"
                                sizes="100vw"
                                cover
                                :eager="($offset + $i) === 0 && $n === 0"
                            />
                            </div>
                        </a>
                    </div>
                @endforeach
                @if ($slides->isEmpty())
                    <div data-cover class="aspect-[4/3] max-h-[85svh] w-full shrink-0 basis-full bg-bg-soft md:aspect-[5/2]"></div>
                @endif
            </div>

            @if ($slides->count() > 1)
                {{-- Kontrol hanya muncul saat JavaScript aktif; tanpa itu foto tetap dapat digeser. --}}
                <button type="button" data-carousel-prev aria-label="Previous photo"
                        class="absolute left-3 top-1/2 hidden size-11 -translate-y-1/2 items-center justify-center bg-white/85 text-ink hover:bg-white [.js_&]:flex md:left-6">
                    <span aria-hidden="true">&larr;</span>
                </button>
                <button type="button" data-carousel-next aria-label="Next photo"
                        class="absolute right-3 top-1/2 hidden size-11 -translate-y-1/2 items-center justify-center bg-white/85 text-ink hover:bg-white [.js_&]:flex md:right-6">
                    <span aria-hidden="true">&rarr;</span>
                </button>
                <div class="absolute bottom-3 right-4 hidden gap-2 [.js_&]:flex md:bottom-5 md:right-8">
                    @foreach ($slides as $n => $photo)
                        <button type="button" data-carousel-dot aria-label="Go to photo {{ $n + 1 }}" aria-current="{{ $n === 0 ? 'true' : 'false' }}"
                                class="size-2 bg-white/50 aria-[current=true]:bg-white"></button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Nama + ringkasan di kiri, lembar data di kanan (seperti halaman detail). --}}
        <div class="container-page grid gap-x-6 gap-y-8 pt-6 md:grid-cols-12 md:pt-8 md:min-h-[17rem]">
            <div class="md:col-span-6">
                <h2 class="text-h1 font-medium uppercase leading-[1.1] tracking-[-0.02em]">
                    <a href="{{ $p->url() }}" data-project-link class="hover:underline">{{ $p->name }}</a>
                </h2>
                @if ($summary)
                    <p class="mt-4 max-w-[60ch] text-small leading-[1.7] text-ink-muted">{{ $summary }}</p>
                @endif
                <a href="{{ $p->url() }}" data-project-link class="label mt-5 inline-block border-b border-ink pb-0.5">View project &rarr;</a>
            </div>

            @if ($facts)
                <dl class="text-small md:col-span-5 md:col-start-8">
                    @foreach ($facts as $label => $value)
                        <div class="flex justify-between gap-4 border-t border-line py-2.5 last:border-b">
                            <dt class="text-ink-muted">{{ $label }}</dt>
                            <dd class="text-right">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif
        </div>
    </article>
@empty
    @if ($offset === 0)
        <p class="container-page py-24 text-ink-muted">Belum ada proyek yang dipublikasikan.</p>
    @endif
@endforelse

@if ($nextUrl)
    <div data-sentinel data-next="{{ $nextUrl }}" data-next-count="{{ $nextCount }}" class="h-px" aria-hidden="true"></div>
@endif
