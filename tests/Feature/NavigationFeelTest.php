<?php

namespace Tests\Feature;

use App\Models\Organization;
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
            $this->assertMatchesRegularExpression('/<link rel="preload" href="[^"]*'.preg_quote($file, '/').'" as="font"[^>]*crossorigin/', $html, $file);
            $this->assertFileExists(public_path('vendor/'.(str_starts_with($file, 'plus') ? 'fonts/' : 'phosphor-2.1.1/').$file));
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

    public function test_chartjs_comes_before_every_script_that_draws_a_chart(): void
    {
        // Laravel files each @push under how deeply the view is nested, so a chart script pushed from a deeper
        // include could come out before the library and find no Chart (the demand panel stayed blank, 2026-12-03).
        $chart = 'vendor/chart.js-4.4.4/chart.umd.min.js';

        $admin = User::factory()->create(['role' => 'admin']);
        $org = Organization::create([
            'user_id' => User::factory()->create()->id,
            'org_name' => 'Test Blood Bank',
            'org_type' => 'blood_bank',
            'verification_status' => 'approved',
            'city' => 'Panabo City',
        ]);

        foreach ([
            'admin' => [$admin, 'admin.dashboard', ['demandChart', 'trendChart']],
            'organization' => [$org->user, 'organization.dashboard', ['demandChart']],
        ] as $portal => [$user, $route, $canvases]) {
            $html = $this->actingAs($user)->get(route($route))->assertOk()->getContent();
            $library = strpos($html, $chart);
            $this->assertNotFalse($library, "{$portal}: Chart.js missing");

            foreach ($canvases as $id) {
                $script = strpos($html, "getElementById('{$id}')");
                $this->assertNotFalse($script, "{$portal}: {$id} script missing");
                $this->assertLessThan($script, $library, "{$portal}: Chart.js loads after the {$id} script");
            }
        }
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

    public function test_any_move_to_another_page_is_answered_at_once(): void
    {
        $js = file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString("'is-navigating'", $js);
        $this->assertStringContainsString("const SCOPE = '.app-shell'", $js);
        $this->assertStringContainsString("closest('.sidebar-nav, .app-tabbar')", $js); // the pressed menu item turns active
        $this->assertStringContainsString("document.addEventListener('submit'", $js);

        // The line waits 100 ms (a quick page never flashes it) and moves with transform, never width (no layout per frame).
        $css = file_get_contents(resource_path('css/app.scss'));
        $this->assertStringContainsString('html.is-navigating::after', $css);
        $this->assertStringContainsString('bl-nav-line 10s cubic-bezier(.1, .6, .2, 1) .1s both', $css);
        $this->assertStringContainsString('@keyframes bl-nav-line { from { transform: scaleX(0); } to { transform: scaleX(.85); } }', $css);
    }

    public function test_every_file_download_is_kept_off_the_page_line(): void
    {
        // A download leaves the page in place, so starting the line would leave it running. app.js's isFile()
        // must recognise every route that answers with a file; this mirrors its rule.
        $isFile = fn (string $path) => preg_match('/\.(csv|ics|pdf|png|jpe?g|webp|zip)$/i', $path)
            || preg_match('#/document$#', $path)
            || str_starts_with($path, '/avatars/');

        $this->assertStringContainsString('/\.(csv|ics|pdf|png|jpe?g|webp|zip)$/i', file_get_contents(resource_path('js/app.js')));

        $files = collect(app('router')->getRoutes()->getRoutes())
            ->filter(fn ($route) => in_array('GET', $route->methods()))
            ->filter(fn ($route) => preg_match('/(^|\.)(exports\.|calendar$|document$|avatars\.show$)/', (string) $route->getName()));

        $this->assertGreaterThanOrEqual(8, $files->count());
        foreach ($files as $route) {
            $path = '/'.preg_replace('/\{[^}]+\}/', '7', $route->uri());
            $this->assertTrue((bool) $isFile($path), "{$route->getName()} ({$path}) would start the page line");
        }
    }

    public function test_a_search_on_its_way_shows_still_rows_shaped_like_the_answer(): void
    {
        $js = file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString('window.blSearchWait', $js);
        $this->assertStringContainsString("status.setAttribute('role', 'status')", $js); // screen readers still hear "Searching…"
        $this->assertStringContainsString("row.setAttribute('aria-hidden', 'true')", $js);

        // Still: the placeholder rules carry no animation (no shimmer, no pulsing).
        $css = file_get_contents(resource_path('css/app.scss'));
        $start = strpos($css, '// ===== Search results that are on their way =====');
        $block = substr($css, $start, strpos($css, '// =====', $start + 10) - $start);
        $this->assertStringContainsString('.bl-skel {', $block);
        $this->assertStringNotContainsString('animation', $block);
    }

    public function test_every_live_search_says_it_is_searching_and_ignores_late_answers(): void
    {
        $this->assertStringContainsString('window.blSearchNote', file_get_contents(resource_path('js/app.js')));

        // view => how many search boxes it has
        $boxes = [
            'organization/stock/index' => 3,
            'organization/stock/trace' => 1,
            'organization/drives/show' => 1,
            'organization/drives/create' => 1,
        ];
        foreach ($boxes as $view => $count) {
            $source = file_get_contents(resource_path("views/{$view}.blade.php"));
            $this->assertSame($count, substr_count($source, "'Searching…'"), "{$view}: searching note");
            $this->assertSame($count, substr_count($source, 'window.blSearchWait('), "{$view}: still rows while searching");
            $this->assertGreaterThanOrEqual($count, substr_count($source, '// A late answer for older text is dropped.'), "{$view}: late answers");
        }

        // The two donor searches used to show nothing at all when no one matched or the request failed.
        foreach (['organization/stock/index', 'organization/drives/show'] as $view) {
            $source = file_get_contents(resource_path("views/{$view}.blade.php"));
            $this->assertStringContainsString("'No member matches.'", $source, $view);
            $this->assertStringContainsString("'Couldn\\'t search right now. Try again.'", $source, $view);
        }
    }

    public function test_buttons_press_in_and_success_messages_arrive_gently_unless_motion_is_reduced(): void
    {
        $css = file_get_contents(resource_path('css/app.scss'));

        $this->assertStringContainsString('scale: .97', $css);
        $this->assertStringContainsString('@keyframes bl-arrive', $css);
        $this->assertStringContainsString('html[data-motion="reduce"] { @include bl-no-feel; }', $css);
        $this->assertStringContainsString('@media (prefers-reduced-motion: reduce) { html { @include bl-no-feel; } }', $css);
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
