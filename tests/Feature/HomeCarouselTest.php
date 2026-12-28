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

/** Carousel penuh lebar di Home dari proyek yang ditandai, plus deskripsi singkat dari Website Settings. */
class HomeCarouselTest extends TestCase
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

    private function project(string $name, bool $onHome, bool $withCover = true, bool $publish = true): Project
    {
        $project = app(CreateProject::class)->handle(['name' => $name, 'category_id' => $this->category->id]);

        if ($withCover) {
            $image = imagecreatetruecolor(1600, 900);
            $path = tempnam(sys_get_temp_dir(), 'img_');
            $this->tempFiles[] = $path;
            imagejpeg($image, $path, 80);

            app(AttachMedia::class)->handle(app(UploadMedia::class)->handle($path, $name.'.jpg')->fresh(), $project->fresh(), 'cover');
        }

        if ($publish) {
            $project = app(PublishProject::class)->handle($project->fresh());
        }

        $project->forceFill(['show_on_home' => $onHome])->save();

        return $project;
    }

    public function test_marked_live_projects_with_a_cover_appear_in_the_carousel(): void
    {
        $this->project('Rumah Tropis', onHome: true);
        $this->project('Tidak Ditandai', onHome: false);

        $html = $this->get('/')->assertOk()->assertSee('data-carousel', false)->getContent();

        $carousel = substr($html, strpos($html, 'data-carousel'), strpos($html, 'id="project-grid"') - strpos($html, 'data-carousel'));
        $this->assertStringContainsString('Rumah Tropis', $carousel);
        $this->assertStringNotContainsString('Tidak Ditandai', $carousel);
        $this->assertStringContainsString('srcset', $carousel);
    }

    public function test_without_any_marked_project_the_carousel_shows_the_latest_live_projects(): void
    {
        $this->project('Proyek Satu', onHome: false);
        $this->project('Proyek Dua', onHome: false);

        $html = $this->get('/')->assertOk()->assertSee('data-carousel', false)->getContent();

        $carousel = substr($html, strpos($html, 'data-carousel'), strpos($html, 'id="project-grid"') - strpos($html, 'data-carousel'));
        $this->assertStringContainsString('Proyek Satu', $carousel);
        $this->assertStringContainsString('Proyek Dua', $carousel);
    }

    public function test_intro_falls_back_to_the_first_paragraph_of_the_company_description(): void
    {
        Settings::setMany(['company_description' => "Paragraf pertama studio.\n\nParagraf kedua yang tidak ikut."]);

        $this->get('/')->assertOk()->assertSee('<p>Paragraf pertama studio.</p>', false)->assertDontSee('<p>Paragraf kedua', false);
    }

    public function test_carousel_skips_unpublished_projects_and_projects_without_a_cover(): void
    {
        $this->project('Masih Draft', onHome: true, publish: false);
        $this->project('Tanpa Cover', onHome: true, withCover: false);

        $this->get('/')->assertOk()->assertDontSee('data-carousel', false);
    }

    public function test_carousel_is_only_on_the_plain_first_page(): void
    {
        $this->project('Rumah Tropis', onHome: true);

        $this->get('/?category='.$this->category->slug)->assertOk()->assertDontSee('data-carousel', false);
        $this->get('/?page=2')->assertOk()->assertDontSee('data-carousel', false);
    }

    public function test_home_intro_shows_from_settings_and_is_escaped(): void
    {
        Settings::setMany(['home_intro' => 'Studio desain <b>tropis</b>.']);

        $this->get('/')->assertOk()
            ->assertSee('aria-label="Introduction"', false)
            ->assertSee('Studio desain', false)
            ->assertDontSee('<b>tropis</b>', false);
    }

    public function test_home_without_intro_or_carousel_looks_like_before(): void
    {
        $this->get('/')->assertOk()->assertDontSee('data-carousel', false)->assertDontSee('aria-label="Introduction"', false);
    }
}
