{{--
    Kerangka pemuatan satu batch penuh, setinggi item asli (bingkai foto + judul + kategori), sehingga saat
    digantikan konten nyata tinggi halaman tidak berubah (SRS 12.1: hindari layout shift).
--}}
@use('App\Support\GridPattern')

@foreach (range(0, GridPattern::PROJECTS_PER_PAGE - 1) as $i)
    <div data-skeleton aria-hidden="true">
        <div class="skeleton aspect-[4/3] max-h-[85svh] w-full md:aspect-[2/1]"></div>
        {{-- Tinggi baris sama dengan teks asli: judul 24px + kategori 21px + jarak 12px. --}}
        <div class="container-page pt-3">
            <div class="skeleton h-6 w-1/3"></div>
            <div class="skeleton h-[21px] w-1/4" style="opacity:.6"></div>
        </div>
    </div>
@endforeach
