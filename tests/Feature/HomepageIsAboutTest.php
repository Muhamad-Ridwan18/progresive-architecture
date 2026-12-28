<?php

namespace Tests\Feature;

use App\Actions\About\PublishAbout;
use App\Actions\About\SaveAboutDraft;
use App\Models\AboutPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Homepage = halaman About; daftar proyek ada di /projects; /about dialihkan permanen ke /. */
class HomepageIsAboutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $page = AboutPage::current();
        $page = app(SaveAboutDraft::class)->handle($page, ['overview' => ['heading' => 'Tentang kami', 'body' => 'Kontraktor.']], $page->draft_version);
        app(PublishAbout::class)->handle($page);
    }

    public function test_the_root_url_serves_the_about_page(): void
    {
        $this->get('/')->assertOk()->assertSee('Tentang kami')->assertSee('Kontraktor.');
    }

    public function test_the_old_about_url_redirects_permanently_and_keeps_the_query(): void
    {
        $this->get('/about')->assertStatus(301)->assertRedirect(route('home'));
        $this->get('/about?member=abc123def456')->assertStatus(301)->assertRedirect(route('home', ['member' => 'abc123def456']));
    }

    public function test_projects_list_lives_at_projects_and_the_menu_links_to_it(): void
    {
        $this->get('/projects')->assertOk()->assertSee('Projects')->assertSee('href="'.route('projects.index').'"', false);
        $this->assertSame(url('/projects'), route('projects.index'));
    }

    public function test_sitemap_lists_the_homepage_and_the_projects_page(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertSee('<loc>'.url('/').'</loc>', false)->assertSee('<loc>'.url('/projects').'</loc>', false);
    }
}
