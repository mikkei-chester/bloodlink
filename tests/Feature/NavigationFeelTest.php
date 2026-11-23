<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Moving between signed-in pages should not flash: the fonts every page needs are preloaded in <head>, and
 * the page transition rules (resources/css/app.scss) name the sidebar and bars so they stay put.
 */
class NavigationFeelTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_in_pages_preload_the_text_and_icon_fonts(): void
    {
        $member = User::factory()->create(['role' => 'requester']);

        $html = $this->actingAs($member)->get(route('dashboard'))->assertOk()->getContent();

        foreach (['plus-jakarta-sans-latin-wght-normal.woff2', 'regular/Phosphor.woff2', 'fill/Phosphor-Fill.woff2'] as $file) {
            $this->assertMatchesRegularExpression('/<link rel="preload" href="[^"]*' . preg_quote($file, '/') . '" as="font"[^>]*crossorigin/', $html, $file);
            $this->assertFileExists(public_path('vendor/' . (str_starts_with($file, 'plus') ? 'fonts/' : 'phosphor-2.1.1/') . $file));
        }
    }

    public function test_chartjs_loads_only_on_pages_that_draw_a_chart_and_only_once(): void
    {
        $chart = 'vendor/chart.js-4.4.4/chart.umd.min.js';

        foreach (['admin', 'organization', 'member'] as $layout) {
            $this->assertStringNotContainsString('chart.umd', file_get_contents(resource_path("views/components/layouts/{$layout}.blade.php")), "{$layout} layout");
        }

        // The admin dashboard has two charts (its trend and the demand panel) but one copy of the library.
        $admin = User::factory()->create(['role' => 'admin']);
        $html = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, $chart));
        $this->assertStringContainsString('data-chart-wait', $html);

        // A page with no chart does not load it.
        $this->assertStringNotContainsString($chart, $this->actingAs($admin)->get(route('admin.organizations.index'))->getContent());
    }

    public function test_every_map_box_shows_a_placeholder_until_leaflet_draws_it(): void
    {
        foreach ([
            'member/drives/show' => 'id="fdddMap" class="bl-map-wait"',
            'member/requests/create' => 'id="rbMap" class="bl-map-wait"',
            'organization/drives/create' => 'id="driveLocationMap" class="bl-map-wait"',
        ] as $view => $markup) {
            $this->assertStringContainsString($markup, file_get_contents(resource_path("views/{$view}.blade.php")), $view);
        }

        $css = file_get_contents(resource_path('css/app.scss'));
        $this->assertStringContainsString('.bl-map-wait:not(.leaflet-container)', $css);
        $this->assertStringContainsString('[data-chart-wait]:not(.is-drawn)', $css);
    }

    public function test_a_menu_press_is_answered_at_once(): void
    {
        $js = file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString("'is-navigating'", $js);
        $this->assertStringContainsString('.sidebar a[href], .app-tabbar a[href], .app-topbar a[href]', $js);
        $this->assertStringContainsString('html.is-navigating::after', file_get_contents(resource_path('css/app.scss')));
    }

    public function test_all_three_layouts_include_the_preload_and_the_stylesheet_names_the_bars(): void
    {
        foreach (['member', 'admin', 'organization'] as $layout) {
            $this->assertStringContainsString("@include('partials.app-preload')", file_get_contents(resource_path("views/components/layouts/{$layout}.blade.php")), $layout);
        }

        $css = file_get_contents(resource_path('css/app.scss'));
        $this->assertStringContainsString('@view-transition { navigation: auto; }', $css);
        foreach (['app-sidebar', 'app-topbar', 'app-tabbar'] as $name) {
            $this->assertStringContainsString("view-transition-name: {$name}", $css);
        }
    }
}
