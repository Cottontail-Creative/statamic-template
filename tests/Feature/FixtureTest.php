<?php

use Cottontail\StatamicKit\Testing\SmokeTestsSitemap;

uses(SmokeTestsSitemap::class);

it('serves every page published in the SEO Pro sitemap', function () {
    $this->assertEveryRouteInSitemapReturns200();

    $sitemap = $this->get('/sitemap.xml')->assertOk();
    $xml = simplexml_load_string($sitemap->getContent());
    $paths = collect($xml->xpath('//*[local-name()="url"]/*[local-name()="loc"]'))
        ->map(fn ($url) => parse_url((string) $url, PHP_URL_PATH) ?: '/')
        ->sort()->values()->all();

    expect($paths)->toBe(['/', '/about', '/blog/welcome', '/privacy']);
});

it('renders fixture content and SEO Pro metadata', function (string $path, string $title, string $description) {
    $response = $this->get($path)->assertOk();
    $response->assertSee('<h1>'.$title.'</h1>', false)
        ->assertSee('<title>'.$title, false)
        ->assertSee('name="description" content="'.$description.'"', false)
        ->assertSee('rel="canonical"', false);

    $html = new DOMDocument;
    $html->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($html);
    $canonical = $xpath->evaluate('string(//link[@rel="canonical"]/@href)');

    expect($canonical)->toBe(rtrim(config('app.url'), '/').($path === '/' ? '' : $path));
})->with([
    ['/', 'Home', 'A minimal Statamic fixture with a content page and a blog entry.'],
    ['/about', 'About', 'About this unstyled Statamic template and its fixture content.'],
    ['/blog/welcome', 'Welcome to the blog', 'The first fixture blog entry demonstrates dated content in Statamic.'],
    ['/privacy', 'Privacy policy', 'How this website collects, uses and protects information about its visitors.'],
]);

it('renders the custom missing-page response with a 404 status', function () {
    $this->get('/page-that-does-not-exist')->assertNotFound()
        ->assertSee('<h1>Page not found</h1>', false)
        ->assertSee('Return home');
});
