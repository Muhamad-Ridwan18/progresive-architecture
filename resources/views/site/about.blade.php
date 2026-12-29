@use('Illuminate\Support\Str')

@php
    $overview = $content['overview'];
    $history = $content['history'];
    $vision = $content['vision_mission']['vision'];
    $mission = $content['vision_mission']['mission'];
    $description = $overview['body'] ? Str::limit(trim(preg_replace('/\s+/', ' ', $overview['body'])), 160) : null;

    // Bagian kosong tidak ditampilkan (SRS 3.5). Tim ada di bagian "Team" halaman ini (kartu yang membuka profil dengan halus).
    $hasHistory = $history['body'] || $history['milestones'];
    $hasVisionMission = $vision || $mission;
    $gap = 'mt-20 md:mt-28';

    // Company Values: bila ada yang berfoto, tampil sebagai deretan foto berketerangan (mockup); jika tidak, baris besar.
    $valuesHavePhotos = collect($content['values'])->contains(fn (array $value): bool => $valuePhotos->has($value['id']));
    $valueColumns = count($content['values']) >= 3 ? 'sm:grid-cols-2 lg:grid-cols-3' : 'sm:grid-cols-2';
    $statColumns = [1 => 'md:grid-cols-1', 2 => 'md:grid-cols-2', 3 => 'md:grid-cols-3', 4 => 'md:grid-cols-4'][min(max(count($content['statistics']), 1), 4)];

    // Pernyataan visi: kalimat pertama besar, sisanya paragraf biasa (mockup).
    $visionParts = $vision ? preg_split('/(?<=[.!?])\s+/', trim($vision), 2) : [];
@endphp

<x-layouts.app title="About" :description="$description" :noindex="$preview">
    @if ($preview)
        <x-preview-banner :edit-url="url('/admin/about-us')" />
    @endif

    {{-- Carousel cover semua proyek, selalu dengan teks hero di atasnya (mockup). Tanpa proyek berfoto, bagian ini tidak ada. --}}
    @if ($heroSlides->isNotEmpty())
        <section data-carousel data-hero class="relative bg-bg-soft" aria-roledescription="carousel" aria-label="Projects">
            <div data-carousel-track class="flex snap-x snap-mandatory overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                @foreach ($heroSlides as $slide)
                    <a href="{{ $slide->url() }}" aria-label="{{ $slide->name }}"
                       class="block aspect-[4/3] max-h-[calc(100svh-var(--header-height))] w-full shrink-0 basis-full snap-center overflow-hidden md:aspect-[16/9]">
                        <x-responsive-image :usage="$slide->cover" :alt="$slide->name" sizes="100vw" cover :eager="$loop->first" />
                    </a>
                @endforeach
            </div>

            <div class="pointer-events-none absolute inset-x-0 bottom-0 h-1/2" style="background:linear-gradient(to top, rgb(0 0 0 / .45), transparent)"></div>
            {{-- Teks dipecah setelah koma pertama: "Beyond form," / "towards meaning" (tiap baris tidak terpotong). --}}
            <p class="pointer-events-none absolute bottom-10 left-6 max-w-[calc(100%-3rem)] text-xl font-light uppercase leading-[1.25] tracking-[0.14em] text-white sm:text-3xl md:bottom-16 md:left-16 md:text-5xl"
               style="text-shadow:0 2px 24px rgb(0 0 0 / .35)">{!! preg_replace('/,\s+/', ',<br>', e($content['hero']['text'] ?: 'Beyond form, towards meaning'), 1) !!}</p>

            @if ($heroSlides->count() > 1)
                {{-- Panah hanya muncul saat JavaScript aktif; tanpa itu foto tetap dapat digeser. --}}
                <button type="button" data-carousel-prev aria-label="Previous project"
                        class="absolute left-2 top-1/2 hidden h-16 w-12 -translate-y-1/2 items-center justify-center text-5xl font-light leading-none text-white [.js_&]:flex md:left-6" style="text-shadow:0 1px 12px rgb(0 0 0 / .4)">
                    <span aria-hidden="true">&#8249;</span>
                </button>
                <button type="button" data-carousel-next aria-label="Next project"
                        class="absolute right-2 top-1/2 hidden h-16 w-12 -translate-y-1/2 items-center justify-center text-5xl font-light leading-none text-white [.js_&]:flex md:right-6" style="text-shadow:0 1px 12px rgb(0 0 0 / .4)">
                    <span aria-hidden="true">&#8250;</span>
                </button>
                <div class="absolute bottom-4 right-6 hidden gap-2 [.js_&]:flex md:bottom-8 md:right-16">
                    @foreach ($heroSlides as $slide)
                        <button type="button" data-carousel-dot aria-label="Go to {{ $slide->name }}" aria-current="{{ $loop->first ? 'true' : 'false' }}"
                                class="size-2 rounded-full bg-white/50 aria-[current=true]:bg-white"></button>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    {{-- Judul besar berhuruf kapital (mockup) --}}
    <section class="container-page {{ $heroSlides->isNotEmpty() ? 'pt-10 md:pt-12' : 'pt-14 md:pt-16' }}">
        <p class="label text-ink-muted">About</p>
        <h1 class="mt-6 max-w-[20ch] text-display font-medium uppercase leading-[1.05] tracking-[-0.02em]">{{ $overview['heading'] ?: 'About' }}</h1>
    </section>

    {{-- Studio (Company Overview) --}}
    @if ($overview['body'])
        <section class="container-page {{ $gap }} grid gap-6 border-t border-line pt-6 md:grid-cols-12 md:gap-x-6">
            <h2 class="label text-ink-muted md:col-span-3">Studio</h2>
            <x-prose :text="$overview['body']" class="max-w-[68ch] text-lead md:col-span-8" />
        </section>
    @endif

    {{-- Company History --}}
    @if ($hasHistory)
        <section class="container-page {{ $gap }} grid gap-6 border-t border-line pt-6 md:grid-cols-12 md:gap-x-6">
            <h2 class="label text-ink-muted md:col-span-3">History</h2>
            <div class="md:col-span-8">
                <x-prose :text="$history['body']" class="max-w-[68ch] text-lead" />

                @if ($history['milestones'])
                    <ol class="{{ $history['body'] ? 'mt-12' : '' }} divide-y divide-line border-y border-line">
                        @foreach ($history['milestones'] as $milestone)
                            <li class="grid gap-2 py-5 md:grid-cols-[7rem_1fr] md:gap-6">
                                <span class="label text-ink-muted">{{ $milestone['year'] }}</span>
                                <div>
                                    <p class="text-h3 font-medium">{{ $milestone['title'] }}</p>
                                    @if ($milestone['description'])
                                        <p class="mt-1 text-ink-muted">{{ $milestone['description'] }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </section>
    @endif

    {{-- Vision & Mission --}}
    @if ($hasVisionMission)
        <section class="container-page {{ $gap }} grid gap-6 border-t border-line pt-6 md:grid-cols-12 md:gap-x-6">
            <h2 class="label text-ink-muted md:col-span-3">{{ $vision && $mission ? 'Vision & Mission' : ($vision ? 'Vision' : 'Mission') }}</h2>
            <div class="md:col-span-8">
                @if ($vision)
                    <p class="max-w-[40ch] text-h2 font-medium leading-[1.3] tracking-[-0.02em] md:text-h1">{{ $visionParts[0] }}</p>
                    @if (isset($visionParts[1]))
                        <p class="mt-6 max-w-[68ch] text-lead text-ink-muted">{{ $visionParts[1] }}</p>
                    @endif
                @endif
                @if ($mission)
                    <x-prose :text="$mission" class="{{ $vision ? 'mt-10' : '' }} max-w-[68ch] text-lead" />
                @endif
            </div>
        </section>
    @endif

    {{-- Company Values --}}
    @if ($content['values'] && $valuesHavePhotos)
        {{-- Foto berketerangan sebaris tepat di bawah Vision, tanpa garis pemisah (mockup). Judul nilai = keterangan foto. --}}
        <section class="container-page {{ $hasVisionMission ? 'mt-12 md:mt-16' : $gap }} md:grid md:grid-cols-12 md:gap-x-6" aria-label="Company values" data-layout="photos">
            <ul class="grid gap-x-6 gap-y-10 md:col-span-8 md:col-start-4 {{ $valueColumns }}">
                @foreach ($content['values'] as $value)
                    @php $photo = $valuePhotos->get($value['id']); @endphp
                    <li>
                        <figure>
                            <div class="aspect-[4/3] overflow-hidden bg-bg-soft">
                                @if ($photo)
                                    <x-responsive-image
                                        :usage="$photo"
                                        :alt="$photo->alt_text ?: $value['title']"
                                        sizes="(min-width: 1024px) 31vw, (min-width: 640px) 48vw, 100vw"
                                        cover
                                    />
                                @endif
                            </div>
                            <figcaption class="mt-3 flex items-start gap-3 text-small uppercase leading-snug tracking-[0.08em]">
                                <span aria-hidden="true" class="mt-[0.45em] size-1.5 shrink-0 bg-ink"></span>
                                <span>{{ $value['title'] }}</span>
                            </figcaption>
                            @if ($value['description'])
                                <p class="mt-2 pl-[1.125rem] text-small normal-case leading-[1.6] tracking-normal text-ink-muted">{{ $value['description'] }}</p>
                            @endif
                        </figure>
                    </li>
                @endforeach
            </ul>
        </section>
    @elseif ($content['values'])
        {{-- Tanpa foto: baris besar berhuruf kapital. --}}
        <section class="container-page {{ $gap }} border-t border-line" aria-label="Company values" data-layout="rows">
            @foreach ($content['values'] as $value)
                <div class="border-b border-line py-7">
                    <h2 class="text-h1 font-medium uppercase leading-[1.1] tracking-[-0.02em] md:text-display">{{ $value['title'] }}</h2>
                    @if ($value['description'])
                        <p class="mt-3 max-w-[60ch] text-ink-muted">{{ $value['description'] }}</p>
                    @endif
                </div>
            @endforeach
        </section>
    @endif

    {{-- Company Statistics --}}
    @if ($content['statistics'])
        <section class="container-page {{ $gap }}" aria-label="Company statistics">
            <dl class="grid gap-x-12 gap-y-12 {{ $statColumns }}">
                @foreach ($content['statistics'] as $stat)
                    <div class="flex flex-col-reverse border-t-2 border-ink pt-4">
                        <dt class="mt-3 text-small text-ink-muted">{{ $stat['label'] }}</dt>
                        <dd class="text-display font-medium leading-none tracking-[-0.02em] md:text-display">{{ $stat['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif

    @if ($members->isNotEmpty())
        @include('site._team', ['members' => $members, 'selectedId' => $selected['id'] ?? null, 'photos' => $photos, 'teamUrl' => $preview ? route('about.preview') : route('home'), 'gap' => $gap])
    @endif

    <div class="pb-8"></div>
</x-layouts.app>
