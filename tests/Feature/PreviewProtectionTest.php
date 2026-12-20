<?php

use Illuminate\Support\Facades\File;
use Statamic\Facades\Entry;
use Statamic\Facades\StaticCache;
use Statamic\SeoPro\ServiceProvider;
use Statamic\StaticCaching\StaticCacheManager;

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

beforeEach(function () {
    $this->withoutVite();
    config([
        'statamic.static_caching.strategy' => 'full',
        'statamic.static_caching.strategies.full.path' => storage_path('framework/testing/preview-'.bin2hex(random_bytes(8))),
    ]);
    // Booting with full caching may already have resolved a driver with the old path.
    $this->app->forgetInstance(StaticCacheManager::class);
    StaticCache::clearResolvedInstance(StaticCacheManager::class);
});

afterEach(function () {
    File::deleteDirectory(config('statamic.static_caching.strategies.full.path'));
});

it('runs with the requested SEO addon installation', function () {
    $expected = getenv('EXPECT_SEO_PRO') !== 'false';

    expect(class_exists(ServiceProvider::class))->toBe($expected);
});

it('protects rendered and full-cache HTML only outside production', function (string $path) {
    $response = $this->get($path)->assertOk();
    $preview = config('cottontail-kit.site_env') !== 'production';

    $files = collect(File::allFiles(config('statamic.static_caching.strategies.full.path')))
        ->filter(fn ($file) => $file->getExtension() === 'html');
    expect($files)->not->toBeEmpty();

    $documents = [$response->getContent(), ...$files->map(fn ($file) => $file->getContents())->all()];
    foreach ($documents as $html) {
        $directives = fixtureRobotsDirectives($html);
        expect(in_array('noindex', $directives, true))->toBe($preview)
            ->and(in_array('nofollow', $directives, true))->toBe($preview);
    }
})->with(['/', '/about', '/blog/welcome']);

it('blocks robots on previews and advertises the production sitemap', function () {
    if (config('cottontail-kit.site_env') === 'production') {
        $this->get('/robots.txt')->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertContent("User-agent: *\nAllow: /\nSitemap: ".url('/sitemap.xml')."\n");
    } else {
        $this->get('/robots.txt')->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertContent("User-agent: *\nDisallow: /\n");
    }
});

it('protects uncached error responses on previews', function () {
    $response = $this->get('/missing-preview-fixture')->assertNotFound();
    if (config('cottontail-kit.site_env') !== 'production') {
        expect(fixtureRobotsDirectives($response->getContent()))->toContain('noindex', 'nofollow');
    }
});

it('retains an editors SEO Pro noindex directive in production', function () {
    if (! class_exists(ServiceProvider::class)) {
        $this->markTestSkipped('The addon-free job has no editor SEO settings.');
    }

    $entry = Entry::find('684c5e10-5e5b-4cbf-9b47-6df857051cdc');
    $original = File::get($entry->path());
    $originalSeo = $entry->get('seo');

    try {
        $entry->set('seo', ['robots_indexing' => 'noindex'])->saveQuietly();
        $response = $this->get('/about')->assertOk();
        $directives = fixtureRobotsDirectives($response->getContent());

        expect($directives)->toContain('noindex')
            ->and(in_array('nofollow', $directives, true))->toBe(config('cottontail-kit.site_env') !== 'production');
    } finally {
        $entry->set('seo', $originalSeo)->saveQuietly();
        File::put($entry->path(), $original);
    }
});

it('keeps the public control panel and Pro disabled', function () {
    expect((bool) config('statamic.cp.enabled'))->toBeFalse()
        ->and((bool) config('statamic.editions.pro'))->toBeFalse();

    $this->get('/cp')->assertNotFound();
});
