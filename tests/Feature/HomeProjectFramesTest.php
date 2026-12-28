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

    public function test_every_project_is_a_full_width_cover_frame_in_its_natural_ratio(): void
    {
        $this->project('Rumah Tropis', galleryPhotos: 2);
        $this->project('Paviliun');

        $html = $this->get('/projects')->assertOk()->getContent();

        // Hanya cover (tanpa carousel): satu gambar per proyek, bingkai berukuran rasio aslinya (1600x900 = 1,778).
        $this->assertSame(1, preg_match_all('/<img\s[^>]*alt="Rumah Tropis"/', $html));
        $this->assertSame(1, preg_match_all('/<img\s[^>]*alt="Paviliun"/', $html));
        $this->assertSame(2, substr_count($html, 'aspect-ratio: 1.778'));
        $this->assertStringNotContainsString('data-carousel', $html);
    }

    public function test_project_without_a_ready_cover_is_still_listed_with_an_empty_frame(): void
    {
        $this->project('Tanpa Foto', withCover: false);

        $this->get('/projects')->assertOk()->assertSee('Tanpa Foto')->assertSee('aspect-ratio: 1.5', false);
    }

    public function test_home_is_only_the_project_list_without_a_headline_or_intro(): void
    {
        Settings::setMany(['tagline' => 'Rumah Tropis, dirancang dan dibangun', 'company_description' => 'Studio desain tropis.']);
        $this->project('Rumah Tropis');

        $html = $this->get('/projects')->assertOk()->assertDontSee('aria-label="Introduction"', false)->getContent();

        $this->assertStringContainsString('<h1 class="sr-only">', $html);
        $this->assertStringNotContainsString('Rumah Tropis, dirancang dan dibangun</h1>', $html);
        $this->assertStringContainsString('View project', $html);
        $this->assertStringContainsString('Residential', $html);
    }
}
