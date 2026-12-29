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

    public function test_statistics_come_right_after_the_hero_and_the_overview_text_has_no_title_or_studio_label(): void
    {
        $page = AboutPage::current();
        app(PublishAbout::class)->handle(app(SaveAboutDraft::class)->handle($page, [
            'overview' => ['heading' => 'Judul Besar Lama', 'body' => 'Teks pengantar perusahaan.'],
            'statistics' => [['value' => '25+', 'label' => 'Proyek desain']],
        ], $page->draft_version));

        $html = $this->get('/')->assertOk()->getContent();
        $main = substr($html, strpos($html, '<main'));

        $this->assertLessThan(strpos($main, 'Teks pengantar perusahaan.'), strpos($main, 'Company statistics'));
        // Angka statistik berada di luar bagian About (tujuan #about dimulai setelahnya).
        $this->assertLessThan(strpos($main, 'id="about"'), strpos($main, 'Company statistics'));
        $this->assertStringNotContainsString('>Studio<', $html);
        $this->assertStringContainsString('<h2 class="label text-ink-muted md:col-span-3">About</h2>', $html);
        $this->assertStringContainsString('id="about"', $html);
        $this->assertStringContainsString('href="'.route('home').'#about"', $html);
        // Judul tetap ada untuk pembaca layar dan mesin pencari, tetapi tidak tampil sebagai judul besar.
        $this->assertStringContainsString('<h1 class="sr-only">Judul Besar Lama</h1>', $html);
    }

    public function test_the_menu_home_item_points_to_the_root_and_about_is_an_in_page_link(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $menu = substr($html, strpos($html, 'id="site-menu"'), strpos($html, '</nav>', strpos($html, 'id="site-menu"')) - strpos($html, 'id="site-menu"'));

        $links = [];
        preg_match_all('#<a href="([^"]*)"([^>]*)>\s*([A-Za-z]+)\s*</a>#', $menu, $found, PREG_SET_ORDER);
        foreach ($found as $match) {
            $links[$match[3]] = [$match[1], str_contains($match[2], 'aria-current')];
        }

        $this->assertSame([route('home'), true], $links['Home']);
        $this->assertSame([route('home').'#about', false], $links['About']);
    }

    public function test_menu_links_are_marked_for_the_active_state_script(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(4, substr_count(substr($html, strpos($html, 'id="site-menu"'), 3000), 'data-menu-link'));
        $this->assertStringContainsString('aria-[current=page]:underline', $html);
    }
}
