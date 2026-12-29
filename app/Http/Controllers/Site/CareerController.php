<?php

namespace App\Http\Controllers\Site;

use App\Actions\Recruitment\SubmitApplication;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\JobCategory;
use App\Models\JobVacancy;
use App\Services\Settings;
use App\Support\ApplicationForm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * Halaman Careers publik (SRS 3.7): daftar lowongan, detail, dan formulir lamaran tanpa akun.
 */
class CareerController extends Controller
{
    /**
     * Hanya lowongan yang sedang dibuka yang didaftar; yang sudah Closed atau lewat deadline tidak ditampilkan.
     * Filter kategori lewat query string (`?category=slug`) agar bekerja tanpa JavaScript.
     */
    public function index(Request $request): View
    {
        $categorySlug = $request->query('category');

        $categories = JobCategory::query()
            ->whereHas('vacancies', fn ($q) => $q->open())
            ->orderBy('sort_order')
            ->get();

        $vacancies = JobVacancy::query()
            ->open()
            ->with('category')
            ->when($categorySlug, fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $categorySlug)))
            ->latest('published_at')
            ->get();

        return view('site.careers.index', [
            'vacancies' => $vacancies,
            'categories' => $categories,
            'activeCategory' => $categorySlug,
            // Tab News di halaman Careers (Careers berada di bawah News pada company profile).
            'newsCategories' => Category::query()->ofType(Article::categoryType())->whereHas('articles', fn ($q) => $q->live())->orderBy('sort_order')->get(),
            'intro' => Settings::get('careers_intro'),
        ]);
    }

    public function show(JobVacancy $vacancy): View
    {
        $this->ensureVisible($vacancy);

        return view('site.careers.show', [
            'vacancy' => $vacancy->load('category'),
            'fields' => app(SubmitApplication::class)->formFor($vacancy),
        ]);
    }

    public function apply(Request $request, JobVacancy $vacancy, SubmitApplication $submit): RedirectResponse
    {
        $this->ensureVisible($vacancy);

        // Kolom jebakan: manusia tidak melihatnya. Bot diberi "sukses" palsu.
        if (filled($request->input('website_url'))) {
            return redirect()->route('careers.show', $vacancy);
        }

        // Lowongan Closed atau lewat deadline tidak menerima lamaran (SRS FR-FE-086).
        if (! $vacancy->isOpen()) {
            return redirect()->route('careers.show', $vacancy)
                ->withErrors(['form' => 'This vacancy is closed and no longer accepts applications.']);
        }

        $fields = $submit->formFor($vacancy);
        $validation = ApplicationForm::validation($fields);

        $validated = Validator::make(
            $request->all(),
            [...$validation['rules'], 'consent' => ['accepted']],
            ['consent.accepted' => 'You need to agree to your data being processed for recruitment purposes.'],
            [...$validation['attributes'], 'consent' => 'consent'],
        )->validate();

        $application = $submit->handle(
            $vacancy,
            $validated['answers'] ?? [],
            $validated['files'] ?? [],
        );

        return redirect()
            ->route('careers.show', $vacancy)
            ->with('application_reference', $application->reference_number);
    }

    /** Draft tidak pernah tampil di publik; alamatnya pun dibuat seolah tidak ada. */
    private function ensureVisible(JobVacancy $vacancy): void
    {
        abort_unless($vacancy->status->value !== 'draft', 404);
    }
}
