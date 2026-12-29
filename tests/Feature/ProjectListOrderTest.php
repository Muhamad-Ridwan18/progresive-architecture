<?php

namespace Tests\Feature;

use App\Actions\Projects\CreateProject;
use App\Actions\Projects\PublishProject;
use App\Actions\Projects\SaveProjectDraft;
use App\Enums\CategoryType;
use App\Models\Category;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Daftar proyek diurutkan menurut tahun proyek, terbaru (descending) dulu. */
class ProjectListOrderTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->category = Category::create(['type' => CategoryType::Project, 'name' => 'Residential']);
    }

    private function published(string $name, ?int $year): Project
    {
        $this->travel(1)->minutes();
        $project = app(CreateProject::class)->handle(['name' => $name, 'category_id' => $this->category->id]);
        $project = app(SaveProjectDraft::class)->handle($project, ['year' => $year], $project->draft_version);

        return app(PublishProject::class)->handle($project);
    }

    /** @return list<string> nama proyek sesuai urutan tampil */
    private function listed(string $url = '/projects'): array
    {
        preg_match_all('/<h2[^>]*>\s*([^<]+?)\s*<\/h2>/', $this->get($url)->getContent(), $matches);

        return $matches[1];
    }

    public function test_projects_are_listed_by_year_descending_regardless_of_publish_order(): void
    {
        $this->published('Tahun 2021', 2021);
        $this->published('Tahun 2024', 2024);
        $this->published('Tahun 2019', 2019);

        $this->assertSame(['Tahun 2024', 'Tahun 2021', 'Tahun 2019'], $this->listed());
    }

    public function test_within_a_year_the_later_published_comes_first_and_projects_without_a_year_come_last(): void
    {
        $this->published('Tanpa Tahun', null);
        $this->published('2024 Pertama', 2024);
        $this->published('2024 Kedua', 2024);

        $this->assertSame(['2024 Kedua', '2024 Pertama', 'Tanpa Tahun'], $this->listed());
    }

    public function test_next_and_previous_follow_the_same_year_order(): void
    {
        $this->published('Tahun 2019', 2019);
        $middle = $this->published('Tahun 2021', 2021);
        $this->published('Tahun 2024', 2024);

        // Daftar: 2024, 2021, 2019 -> "Previous" = lebih baru (2024), "Next" = lebih lama (2019).
        $html = $this->get(route('projects.show', $middle->slug))->assertOk()->getContent();
        $nav = substr($html, strpos($html, 'data-project-nav'));

        $this->assertLessThan(strpos($nav, 'Tahun 2019'), strpos($nav, 'Tahun 2024'));
    }
}
