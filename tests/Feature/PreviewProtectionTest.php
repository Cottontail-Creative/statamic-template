<?php

function fixtureRobotsDirectives(string $html): array
{
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);
    $directives = [];

    foreach ($xpath->query('//head/meta[translate(@name,"ROBOTS","robots")="robots"]/@content') as $content) {
        $directives = array_merge($directives, preg_split('/[\s,]+/', strtolower($content->value)));
    }

    return array_values(array_unique($directives));
}

it('protects uncached error responses on previews', function () {
    $this->withoutVite();
    config(['statamic.static_caching.strategy' => null]);

    $response = $this->get('/missing-preview-fixture')->assertNotFound();
    if (config('cottontail-kit.site_env') !== 'production') {
        expect(fixtureRobotsDirectives($response->getContent()))->toContain('noindex', 'nofollow');
    }
});

it('keeps the public control panel and Pro disabled', function () {
    expect((bool) config('statamic.cp.enabled'))->toBeFalse()
        ->and((bool) config('statamic.editions.pro'))->toBeFalse();

    $this->get('/cp')->assertNotFound();
});
