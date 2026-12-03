<?php

namespace Tests\Feature;

use App\Actions\About\PublishAbout;
use App\Actions\About\SaveAboutDraft;
use App\Enums\MediaStatus;
use App\Livewire\ProjectMediaManager;
use App\Models\AboutPage;
use App\Models\MediaUsage;
use App\Models\User;
use App\Support\AboutContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/** Foto Company Values di About Us: satu foto per nilai, tampil sebagai deretan foto berketerangan judul. */
class AboutValuePhotosTest extends TestCase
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

    /** @param list<array<string, mixed>> $values */
    private function pageWithValues(array $values): AboutPage
    {
        $page = AboutPage::current();

        return app(SaveAboutDraft::class)->handle($page, [
            'overview' => ['heading' => 'Tentang kami', 'body' => 'Kontraktor.'],
            'values' => $values,
        ], $page->draft_version);
    }

    private function upload(AboutPage $page, string $valueId, string $name = 'foto.jpg', int $width = 800): void
    {
        Livewire::test(ProjectMediaManager::class, [
            'projectId' => $page->id,
            'role' => AboutPage::valueRole($valueId),
            'kind' => 'about',
        ])->set('uploads', [UploadedFile::fake()->image($name, $width, 1000)]);
    }

    private function usages(AboutPage $page, bool $draft)
    {
        return $page->mediaUsages()->where('is_draft', $draft)->where('role', 'like', 'value:%')->get();
    }

    public function test_every_value_gets_a_stable_id_and_blank_values_are_dropped(): void
    {
        $content = AboutContent::normalize(['values' => [
            ['id' => 'abc123def456', 'title' => 'Tropical future'],
            ['title' => 'Progressive living'],
            ['id' => 'zzzzzzzzzzzz'],
        ]]);

        $this->assertCount(2, $content['values']);
        $this->assertSame('abc123def456', $content['values'][0]['id']);
        $this->assertMatchesRegularExpression('/^[a-z0-9]{6,20}$/', $content['values'][1]['id']);

        $legacy = [['title' => 'A'], ['title' => 'B']];
        $this->assertSame(AboutContent::normalize(['values' => $legacy]), AboutContent::normalize(['values' => $legacy]));
    }

    public function test_uploading_creates_one_draft_photo_for_that_value_only(): void
    {
        $page = $this->pageWithValues([['id' => 'val000000001', 'title' => 'A'], ['id' => 'val000000002', 'title' => 'B']]);

        $this->upload($page, 'val000000001');
        $this->upload($page, 'val000000001', 'dua.jpg', 900);

        $usages = $this->usages($page, true);
        $this->assertCount(1, $usages);
        $this->assertSame('value:val000000001', $usages->first()->role);
        $this->assertSame(MediaStatus::Ready, $usages->first()->file->status);
        $this->assertCount(0, $this->usages($page, false));
    }

    public function test_photos_show_with_uppercase_title_captions_only_after_publish(): void
    {
        $page = $this->pageWithValues([
            ['id' => 'val000000001', 'title' => 'Tropical <future>', 'description' => 'Deskripsi nilai'],
            ['id' => 'val000000002', 'title' => 'Progressive living'],
        ]);
        $this->upload($page, 'val000000001');

        app(PublishAbout::class)->handle($page->refresh());

        $html = $this->get('/about')->assertOk()
            ->assertSee('data-layout="photos"', false)
            ->assertSee('srcset', false)
            ->assertSee('Deskripsi nilai')
            ->assertSee('Progressive living')
            ->assertSee('Tropical &lt;future&gt;', false)
            ->assertDontSee('Tropical <future>', false);

        $this->assertStringContainsString('uppercase', $html->getContent());
    }

    public function test_unpublished_photo_is_not_on_the_website_but_is_in_preview(): void
    {
        $page = $this->pageWithValues([['id' => 'val000000001', 'title' => 'Tropical future']]);
        app(PublishAbout::class)->handle($page);

        $page->refresh();
        $this->upload($page, 'val000000001');

        $this->get('/about')->assertOk()->assertSee('data-layout="rows"', false)->assertDontSee('srcset', false);
        $this->get('/preview/about')->assertOk()->assertSee('data-layout="photos"', false)->assertSee('srcset', false);
    }

    public function test_without_any_photo_values_keep_the_big_rows_layout(): void
    {
        $page = $this->pageWithValues([['id' => 'val000000001', 'title' => 'Tropical future']]);
        app(PublishAbout::class)->handle($page);

        $this->get('/about')->assertOk()->assertSee('data-layout="rows"', false)->assertSee('Tropical future');
    }

    public function test_removing_a_value_removes_its_draft_photo(): void
    {
        $page = $this->pageWithValues([['id' => 'val000000001', 'title' => 'A'], ['id' => 'val000000002', 'title' => 'B']]);
        $this->upload($page, 'val000000001');
        $this->upload($page, 'val000000002');

        $this->pageWithValues([['id' => 'val000000002', 'title' => 'B']]);

        $remaining = $this->usages($page, true);
        $this->assertCount(1, $remaining);
        $this->assertSame('value:val000000002', $remaining->first()->role);
    }

    public function test_photo_of_a_value_without_a_title_yet_survives_autosave(): void
    {
        $page = $this->pageWithValues([['id' => 'val000000001', 'title' => 'A']]);
        $this->upload($page, 'val000000003');

        $this->pageWithValues([['id' => 'val000000001', 'title' => 'A'], ['id' => 'val000000003', 'title' => '']]);

        $this->assertCount(1, $this->usages($page, true));
    }

    public function test_manager_ignores_an_invalid_value_role(): void
    {
        $page = $this->pageWithValues([['id' => 'val000000001', 'title' => 'A']]);

        Livewire::test(ProjectMediaManager::class, ['projectId' => $page->id, 'role' => 'value:../x', 'kind' => 'about'])
            ->assertSet('role', 'gallery');
    }

    public function test_publish_is_blocked_while_a_value_photo_is_still_processing(): void
    {
        $page = $this->pageWithValues([['id' => 'val000000001', 'title' => 'A']]);
        $this->upload($page, 'val000000001');

        MediaUsage::query()->where('usable_type', AboutPage::class)->first()->file->forceFill(['status' => MediaStatus::Processing])->save();

        $this->expectException(ValidationException::class);

        app(PublishAbout::class)->handle($page->refresh());
    }
}
