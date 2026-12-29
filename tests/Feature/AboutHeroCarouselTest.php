<?php

namespace Tests\Feature;

use App\Actions\About\PublishAbout;
use App\Actions\About\SaveAboutDraft;
use App\Actions\Media\AttachMedia;
use App\Actions\Media\UploadMedia;
use App\Actions\Projects\CreateProject;
use App\Actions\Projects\PublishProject;
use App\Actions\Projects\SaveProjectDraft;
use App\Enums\CategoryType;
use App\Models\AboutPage;
use App\Models\Category;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Bagian atas homepage (About): carousel cover semua proyek tayang, dengan teks hero yang selalu tampil. */
class AboutHeroCarouselTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    /** @var list<string> */
    private array $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('media');
        Storage::fake('media-private');

        $this->category = Category::create(['type' => CategoryType::Project, 'name' => 'Residential']);
        $this->publishAbout(['overview' => ['heading' => 'Tentang kami', 'body' => 'Kontraktor.']]);
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $path) {
            @unlink($path);
        }

        parent::tearDown();
    }

    /** @param array<string, mixed> $content */
    private function publishAbout(array $content): void
    {
        $page = AboutPage::current();
        $page = app(SaveAboutDraft::class)->handle($page, $content, $page->draft_version);
        app(PublishAbout::class)->handle($page);
    }

    private function project(string $name, int $year, bool $withCover = true, bool $publish = true): Project
    {
        $project = app(CreateProject::class)->handle(['name' => $name, 'category_id' => $this->category->id]);
        $project = app(SaveProjectDraft::class)->handle($project, ['year' => $year], $project->draft_version);

        if ($withCover) {
            $image = imagecreatetruecolor(1600, 900);
            $path = tempnam(sys_get_temp_dir(), 'img_');
            $this->tempFiles[] = $path;
            imagejpeg($image, $path, 80);

            app(AttachMedia::class)->handle(app(UploadMedia::class)->handle($path, $name.'.jpg')->fresh(), $project->fresh(), 'cover');
        }

        return $publish ? app(PublishProject::class)->handle($project->fresh()) : $project;
    }

    private function hero(string $url = '/'): string
    {
        $html = $this->get($url)->assertOk()->getContent();
        $start = strpos($html, 'data-hero');

        return $start === false ? '' : substr($html, $start, strpos($html, '</section>', $start) - $start);
    }

    public function test_hero_is_a_carousel_of_every_live_project_cover_newest_year_first(): void
    {
        $this->project('Rumah 2019', 2019);
        $this->project('Rumah 2024', 2024);
        $this->project('Rumah 2021', 2021);

        $hero = $this->hero();

        $this->assertSame(3, preg_match_all('/<img\s[^>]*srcset/', $hero));
        $this->assertLessThan(strpos($hero, 'Rumah 2021'), strpos($hero, 'Rumah 2024'));
        $this->assertLessThan(strpos($hero, 'Rumah 2019'), strpos($hero, 'Rumah 2021'));
        $this->assertStringContainsString('data-carousel-next', $hero);
        $this->assertSame(3, substr_count($hero, 'data-carousel-dot'));
    }

    public function test_hero_skips_draft_projects_and_projects_without_a_cover(): void
    {
        $this->project('Rumah Terbit', 2024);
        $this->project('Masih Draft', 2024, publish: false);
        $this->project('Tanpa Cover', 2024, withCover: false);

        $hero = $this->hero();

        $this->assertStringContainsString('Rumah Terbit', $hero);
        $this->assertStringNotContainsString('Masih Draft', $hero);
        $this->assertStringNotContainsString('Tanpa Cover', $hero);
    }

    public function test_hero_text_has_a_default_and_can_be_changed_and_is_escaped(): void
    {
        $this->project('Rumah Terbit', 2024);

        $this->assertStringContainsString('Beyond form,<br>towards meaning', $this->hero());

        $this->publishAbout(['overview' => ['heading' => 'Tentang kami', 'body' => 'Kontraktor.'], 'hero' => ['text' => 'Dibangun <b>untuk</b> hidup']]);

        $hero = $this->hero();
        $this->assertStringContainsString('Dibangun &lt;b&gt;untuk&lt;/b&gt; hidup', $hero);
        $this->assertStringNotContainsString('Beyond form', $hero);
    }

    public function test_a_single_project_has_no_arrows_and_no_projects_means_no_hero(): void
    {
        $this->assertSame('', $this->hero());

        $this->project('Satu-satunya', 2024);

        $hero = $this->hero();
        $this->assertStringContainsString('Satu-satunya', $hero);
        $this->assertStringNotContainsString('data-carousel-next', $hero);
        $this->assertStringNotContainsString('data-carousel-dot', $hero);
    }

    public function test_preview_shows_the_draft_hero_text_while_the_site_keeps_the_published_one(): void
    {
        $this->project('Rumah Terbit', 2024);
        $page = AboutPage::current();
        app(SaveAboutDraft::class)->handle($page, ['overview' => ['heading' => 'Tentang kami', 'body' => 'Kontraktor.'], 'hero' => ['text' => 'Teks Draft Baru']], $page->draft_version);

        $this->assertStringNotContainsString('Teks Draft Baru', $this->hero());

        $this->actingAs(User::factory()->create());
        $this->assertStringContainsString('Teks Draft Baru', $this->hero('/preview/about'));
    }

    public function test_only_five_pill_dots_show_at_first_while_every_slide_keeps_its_own_dot(): void
    {
        foreach (range(2018, 2024) as $year) {
            $this->project('Rumah '.$year, $year);
        }

        $hero = $this->hero();

        $this->assertSame(7, substr_count($hero, 'data-carousel-dot'));
        $this->assertSame(2, preg_match_all('/data-carousel-dot[^>]*class="[^"]*\bhidden\b/', $hero));
        $this->assertStringContainsString('h-1 w-5 rounded-full', $hero);
    }

    public function test_slide_interval_defaults_to_three_seconds_and_can_be_set_in_the_editor(): void
    {
        $this->project('Rumah Terbit', 2024);

        $this->assertStringContainsString('data-interval="3"', $this->hero());

        $this->publishAbout(['overview' => ['heading' => 'Tentang kami', 'body' => 'Kontraktor.'], 'hero' => ['interval' => '8']]);
        $this->assertStringContainsString('data-interval="8"', $this->hero());

        // Nilai di luar 1-60 atau bukan angka dianggap kosong (kembali ke bawaan).
        foreach (['0', '61', '2.5', 'abc'] as $bad) {
            $this->publishAbout(['overview' => ['heading' => 'Tentang kami', 'body' => 'Kontraktor.'], 'hero' => ['interval' => $bad]]);
            $this->assertStringContainsString('data-interval="3"', $this->hero(), "interval {$bad}");
        }
    }
}
