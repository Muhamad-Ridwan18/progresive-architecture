{{--
    Item daftar proyek, masing-masing satu bingkai penuh lebar berisi carousel foto proyek itu (cover + galeri).
    Dipakai halaman penuh dan sebagai fragmen untuk infinite scroll (permintaan AJAX).
--}}
@use('Illuminate\Support\Str')

@forelse ($items as $i => $p)
    @php
        $facts = $p->factList();
        $summary = $p->description ? Str::limit(trim(preg_replace('/\s+/', ' ', $p->description)), 320) : null;
        // Bingkai mengikuti rasio asli cover; hanya foto yang sangat tinggi/pipih dibatasi agar halaman tetap rapi.
        $file = $p->cover?->file;
        $ratio = $file && $file->height ? round(max(1.25, min(2.2, $file->width / $file->height)), 3) : 1.5;
    @endphp

    <article @if (($offset + $i) >= 1) data-reveal @endif style="--d: 0">
        <a href="{{ $p->url() }}" data-project-link class="block">
            <div data-cover style="aspect-ratio: {{ $ratio }}" class="w-full overflow-hidden bg-bg-soft">
                @if ($p->cover)
                    <x-responsive-image :usage="$p->cover" :alt="$p->name" sizes="100vw" cover :eager="($offset + $i) === 0" />
                @endif
            </div>
        </a>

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
