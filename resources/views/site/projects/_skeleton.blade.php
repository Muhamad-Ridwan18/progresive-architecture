{{--
    Kerangka pemuatan satu batch penuh, setinggi item asli (bingkai foto + judul + kategori), sehingga saat
    digantikan konten nyata tinggi halaman tidak berubah (SRS 12.1: hindari layout shift).
--}}
@use('App\Support\GridPattern')

@foreach (range(0, GridPattern::PROJECTS_PER_PAGE - 1) as $i)
    <div data-skeleton aria-hidden="true">
        <div class="skeleton aspect-[4/3] max-h-[85svh] w-full md:aspect-[5/2]"></div>
        <div class="container-page pt-6 md:min-h-[17rem] md:pt-8">
            <div class="skeleton h-9 w-1/3"></div>
            <div class="skeleton mt-4 h-4 w-1/2" style="opacity:.6"></div>
        </div>
    </div>
@endforeach
