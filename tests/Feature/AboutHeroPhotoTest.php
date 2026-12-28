<?php

namespace Tests\Feature;

use App\Actions\About\PublishAbout;
use App\Actions\About\SaveAboutDraft;
use App\Enums\PageStatus;
use App\Livewire\ProjectMediaManager;
use App\Models\AboutPage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Foto hero About Us: bingkai foto penuh di atas halaman, berversi draft/published. */
class AboutHeroPhotoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('media');
        Storage::fake('media-private');

        $this->actingAs(User::factory()->create());
    }

    private function page(): AboutPage
    {
        $page = AboutPage::current();

        return app(SaveAboutDraft::class)->handle($page, [
            'overview' => ['heading' => 'Tentang kami', 'body' => 'Kontraktor.'],
        ], $page->draft_version);
    }

    private function uploadHero(AboutPage $page, string $name = 'hero.jpg', int $width = 1600): void
    {
        Livewire::test(ProjectMediaManager::class, [
            'projectId' => $page->id,
            'role' => AboutPage::ROLE_COVER,
            'kind' => 'about',
        ])->set('uploads', [UploadedFile::fake()->image($name, $width, 700)]);
    }

    public function test_page_without_a_hero_photo_has_no_hero_frame(): void
    {
        app(PublishAbout::class)->handle($this->page());

        $this->get('/about')->assertOk()->assertDontSee('data-hero', false);
    }

    public function test_hero_photo_is_hidden_until_publish_then_shown_above_the_title(): void
    {
        $page = $this->page();
        $this->uploadHero($page);

        $this->get('/preview/about')->assertOk()->assertSee('data-hero', false);

        app(PublishAbout::class)->handle($page->refresh());
        $this->assertSame(PageStatus::Published, $page->refresh()->status);

        $html = $this->get('/about')->assertOk()->assertSee('data-hero', false)->assertSee('srcset', false)->getContent();
        $this->assertLessThan(strpos($html, 'Tentang kami'), strpos($html, 'data-hero'));
    }

    public function test_unpublished_hero_photo_is_not_on_the_website(): void
    {
        $page = $this->page();
        app(PublishAbout::class)->handle($page);

        $this->uploadHero($page->refresh());

        $this->assertSame(PageStatus::UnpublishedChanges, $page->refresh()->status);
        $this->get('/about')->assertOk()->assertDontSee('data-hero', false);
    }

    public function test_replacing_the_hero_photo_keeps_a_single_one(): void
    {
        $page = $this->page();

        $this->uploadHero($page, 'satu.jpg');
        $this->uploadHero($page, 'dua.jpg', 1800);

        $this->assertSame(1, $page->mediaUsages()->where('is_draft', true)->where('role', 'cover')->count());
    }
}
