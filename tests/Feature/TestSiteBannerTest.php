<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The test copy of BloodLink (deploy/laptop/start-test-site.ps1) marks every page as made up; the real
 * site never shows the banner.
 */
class TestSiteBannerTest extends TestCase
{
    private const TEXT = 'Test site: the organizations, people and bags here are made up.';

    public function test_the_real_site_shows_no_test_banner(): void
    {
        $this->get('/')->assertOk()->assertDontSee(self::TEXT);
        $this->get(route('login'))->assertOk()->assertDontSee(self::TEXT);
    }

    public function test_a_test_copy_shows_the_banner_on_public_and_sign_in_pages(): void
    {
        config(['app.test_site' => true]);

        $this->get('/')->assertOk()->assertSee(self::TEXT);
        $this->get(route('login'))->assertOk()->assertSee(self::TEXT);
    }
}
