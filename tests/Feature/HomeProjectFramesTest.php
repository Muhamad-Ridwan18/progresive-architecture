<?php

namespace Tests\Feature;

use App\Actions\Media\AttachMedia;
use App\Actions\Media\UploadMedia;
use App\Actions\Projects\CreateProject;
use App\Actions\Projects\PublishProject;
use App\Enums\CategoryType;
use App\Models\Category;
use App\Models\Project;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Home: tiap proyek satu bingkai penuh lebar dengan carousel fotonya sendiri (cover + galeri), plus deskripsi singkat. */
class HomeProjectFramesTest extends TestCase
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
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $path) {
            @unlink($path);
        }

        parent::tearDown();
    }

    private function photo(string $name, int $shade)
    {
        $image = imagecreatetruecolor(1600, 900);
        imagefilledrectangle($image, 0, 0, 1600, 900, imagecolorallocate($image, $shade, 120, 60));
        $path = tempnam(sys_get_temp_dir(), 'img_');
        $this->tempFiles[] = $path;
        imagejpeg($image, $path, 80);

        return app(UploadMedia::class)->handle($path, $name.'.jpg')->fresh();
    }

    private function project(string $name, int $galleryPhotos = 0, bool $withCover = true): Project
    {
        $project = app(CreateProject::class)->handle(['name' => $name, 'category_id' => $this->category->id]);

        if ($withCover) {
            app(AttachMedia::class)->handle($this->photo($name.'-cover', 10), $project->fresh(), 'cover');
        }

        foreach (range(1, $galleryPhotos) as $n) {
            if ($galleryPhotos > 0) {
                app(AttachMedia::class)->handle($this->photo($name.'-g'.$n, 10 + $n * 20), $project->fresh(), 'gallery', ['sort_order' => $n]);
            }
        }

        return app(PublishProject::class)->handle($project->fresh());
    }

    public function test_every_project_is_a_full_width_frame_with_its_own_carousel_of_cover_and_gallery(): void
    {
        $this->project('Rumah Tropis', galleryPhotos: 2);
        $this->project('Paviliun', galleryPhotos: 0);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, 'data-carousel-track'));
        $this->assertSame(3, preg_match_all('/<img\s[^>]*alt="Rumah Tropis"/', $html), 'cover + 2 gallery photos');
        $this->assertSame(1, preg_match_all('/<img\s[^>]*alt="Paviliun"/', $html));
        // Kontrol hanya untuk proyek yang punya lebih dari satu foto.
        $this->assertSame(1, substr_count($html, 'data-carousel-next'));
    }

    public function test_carousel_is_capped_and_never_repeats_a_photo(): void
    {
        $project = $this->project('Banyak Foto', galleryPhotos: 9);
        $cover = $project->publishedCoverUsage->file;
        app(AttachMedia::class)->handle($cover, $project->fresh(), 'gallery', ['sort_order' => 0]);
        app(PublishProject::class)->handle($project->fresh());

        $html = $this->get('/')->getContent();

        $this->assertSame(6, preg_match_all('/<img\s[^>]*alt="Banyak Foto"/', $html));
    }

    public function test_project_without_a_ready_photo_still_listed_with_an_empty_frame(): void
    {
        $this->project('Tanpa Foto', withCover: false);

        $this->get('/')->assertOk()->assertSee('Tanpa Foto')->assertDontSee('data-carousel-next', false);
    }

    public function test_pagination_fragment_carries_carousels_too(): void
    {
        $this->project('Rumah Tropis', galleryPhotos: 1);

        $this->get('/', ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('data-carousel-track', false);
    }

    public function test_home_intro_shows_from_settings_and_is_escaped(): void
    {
        Settings::setMany(['home_intro' => 'Studio desain <b>tropis</b>.']);

        $this->get('/')->assertOk()
            ->assertSee('aria-label="Introduction"', false)
            ->assertSee('Studio desain', false)
            ->assertDontSee('<b>tropis</b>', false);
    }

    public function test_intro_falls_back_to_the_first_sentence_of_the_company_description(): void
    {
        Settings::setMany(['company_description' => "Kalimat pertama studio. Kalimat kedua yang tidak ikut.\n\nParagraf kedua."]);

        $this->get('/')->assertOk()
            ->assertSee('<p>Kalimat pertama studio.</p>', false)
            ->assertDontSee('<p>Kalimat kedua', false);
    }

    public function test_intro_is_only_on_the_plain_first_page(): void
    {
        Settings::setMany(['home_intro' => 'Studio desain.']);
        $this->project('Rumah Tropis');

        $this->get('/?category='.$this->category->slug)->assertOk()->assertDontSee('aria-label="Introduction"', false);
    }

    public function test_tagline_is_the_home_headline_and_each_frame_shows_name_summary_and_facts(): void
    {
        Settings::setMany(['tagline' => 'Rumah Tropis, dirancang dan dibangun']);
        $this->project('Rumah Tropis');

        $this->get('/')->assertOk()
            ->assertSee('<h1', false)
            ->assertSee('Rumah Tropis, dirancang dan dibangun')
            ->assertSee('Category')
            ->assertSee('Residential')
            ->assertSee('View project');
    }
}
