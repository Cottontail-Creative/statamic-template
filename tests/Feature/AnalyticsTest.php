<?php

use Illuminate\Testing\TestResponse;

const GA4_GTAG_SRC = 'https://www.googletagmanager.com/gtag/js?id=';

beforeEach(function () {
    // Render each request with this test's settings, even when CI enables full caching.
    config(['statamic.static_caching.strategy' => null]);
});

function analyticsPage(): TestResponse
{
    return test()->withoutVite()->get('/')->assertOk();
}

function assertNoAnalytics(TestResponse $response): void
{
    $response->assertDontSee(GA4_GTAG_SRC, false)
        ->assertDontSee('googletagmanager', false)
        ->assertDontSee('dataLayer', false)
        ->assertDontSee('gtag(', false);
}

it('emits the GA4 snippet in production when a measurement ID is configured', function () {
    config([
        'cottontail-kit.site_env' => 'production',
        'services.google_analytics.measurement_id' => 'G-TEST1234',
    ]);

    analyticsPage()
        ->assertSee('<script async src="'.GA4_GTAG_SRC.'G-TEST1234"></script>', false)
        ->assertSee('window.dataLayer = window.dataLayer || [];', false)
        ->assertSee("gtag('js', new Date());", false)
        ->assertSee("gtag('config', 'G-TEST1234');", false);
});

it('emits nothing on a preview even when APP_ENV is production', function () {
    config([
        'app.env' => 'production',
        'cottontail-kit.site_env' => null,
        'services.google_analytics.measurement_id' => 'G-TEST1234',
    ]);
    $this->app['env'] = 'production';

    expect(app()->environment())->toBe('production');

    assertNoAnalytics(analyticsPage());
});

it('emits nothing for a non-production SITE_ENV value', function (?string $siteEnv) {
    config([
        'cottontail-kit.site_env' => $siteEnv,
        'services.google_analytics.measurement_id' => 'G-TEST1234',
    ]);

    assertNoAnalytics(analyticsPage());
})->with(['preview', 'Production', '', 'staging']);

it('emits nothing in production without a measurement ID', function (?string $id) {
    config([
        'cottontail-kit.site_env' => 'production',
        'services.google_analytics.measurement_id' => $id,
    ]);

    assertNoAnalytics(analyticsPage());
})->with([null, '']);

it('escapes the measurement ID', function () {
    config([
        'cottontail-kit.site_env' => 'production',
        'services.google_analytics.measurement_id' => "G-X'</script><script>alert(1)</script>",
    ]);

    $html = analyticsPage()->getContent();

    expect($html)->not->toContain('</script><script>alert(1)')
        ->and($html)->not->toContain("gtag('config', 'G-X'")
        ->and($html)->toContain(GA4_GTAG_SRC.rawurlencode("G-X'</script><script>alert(1)</script>"));
});
