<?php

use Illuminate\Testing\TestResponse;
use Statamic\Facades\GlobalSet;

const GA4_MEASUREMENT_ID_CONFIG = 'services.google_analytics.measurement_id';

beforeEach(function () {
    // Render changes to globals and config between requests instead of reusing cached HTML.
    config(['statamic.static_caching.strategy' => null]);
});

/**
 * Override the privacy global set's values in memory for this test only.
 */
function privacySettings(array $values): void
{
    $variables = GlobalSet::find('privacy')->inDefaultSite();

    foreach ($values as $handle => $value) {
        $variables->set($handle, $value);
    }
}

function privacyPage(): TestResponse
{
    return test()->withoutVite()->get('/privacy')->assertOk();
}

it('renders the privacy policy from the global set with SEO Pro metadata', function () {
    privacyPage()
        ->assertSee('<h1>Privacy policy</h1>', false)
        ->assertSee('<title>Privacy policy', false)
        ->assertSee('name="description" content="How this website collects, uses and protects information about its visitors."', false)
        ->assertSee('rel="canonical"', false)
        ->assertSee('Effective December 22, 2026')
        ->assertSee('This website is run by Example Owner.')
        ->assertSee('<a href="/about">contact page</a>', false)
        ->assertSee('Who we are')
        ->assertSee('Information collected automatically')
        ->assertSee('Cookies')
        ->assertSee('How we use information')
        ->assertSee('Service providers')
        ->assertSee('How long we keep information')
        ->assertSee('Your choices and rights')
        ->assertSee('Children')
        ->assertSee('Changes to this policy')
        ->assertDontSee('Cottontail');
});

it('links to the privacy policy from the layout footer', function () {
    $this->withoutVite()->get('/')->assertOk()
        ->assertSee('<a href="/privacy">Privacy</a>', false);
});

it('describes the contact form only when the site uses one', function () {
    privacyPage()
        ->assertSee('Information you give us')
        ->assertSee('To reply to messages you send us.')
        ->assertSee('Our email delivery provider');

    privacySettings(['uses_contact_form' => false]);

    privacyPage()
        ->assertDontSee('Information you give us')
        ->assertDontSee('To reply to messages you send us.')
        ->assertDontSee('Our email delivery provider')
        ->assertDontSee('contact form');
});

it('describes Turnstile only when the site uses it', function () {
    privacyPage()->assertSee('Turnstile');

    privacySettings(['uses_turnstile' => false]);

    privacyPage()->assertDontSee('Turnstile')->assertDontSee('Cloudflare');
});

it('describes analytics only when a GA4 measurement ID is configured', function () {
    expect(config(GA4_MEASUREMENT_ID_CONFIG))->toBeEmpty();

    privacyPage()
        ->assertDontSee('Google Analytics')
        ->assertDontSee('Google')
        ->assertDontSee('opt-out');

    config([GA4_MEASUREMENT_ID_CONFIG => 'G-TEST1234']);

    privacyPage()
        ->assertSee('We also use Google Analytics')
        ->assertSee('This site sets cookies for Google Analytics.')
        ->assertSee('Google, which provides Google Analytics.')
        ->assertSee('To opt out of Google Analytics');
});

it('never prints an email address, whichever services are on', function () {
    config([GA4_MEASUREMENT_ID_CONFIG => 'G-TEST1234']);
    privacySettings(['uses_contact_form' => true, 'uses_turnstile' => true]);

    $html = privacyPage()->getContent();

    expect($html)->not->toMatch('/[\w.+-]+@[\w-]+\.[\w.-]+/')
        ->and($html)->not->toContain('mailto:');
});
