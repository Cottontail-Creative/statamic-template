<?php

use Statamic\Facades\Entry;
use Statamic\Facades\User;
use Symfony\Component\Process\Process;
use Tests\TestCase;

uses(TestCase::class);

it('commits and pushes an authenticated CP save to the disposable local remote', function () {
    expect(is_file(base_path('.git/cottontail-git-proof')))->toBeTrue();
    expect(realpath(base_path()))->toBe(realpath((string) getenv('GIT_PROOF_SITE')));
    expect(config('statamic.editions.pro'))->toBeTrue()
        ->and(config('statamic.git.enabled'))->toBeTrue()
        ->and(config('statamic.git.automatic'))->toBeTrue()
        ->and(config('statamic.git.push'))->toBeTrue();

    $git = function (array $arguments): string {
        return trim((new Process(['git', ...$arguments], base_path()))->mustRun()->getOutput());
    };
    $remote = $git(['remote', 'get-url', 'origin']);
    expect(realpath($remote))->toBe(realpath((string) getenv('GIT_PROOF_REMOTE')));
    $before = $git(['rev-parse', 'HEAD']);
    $entry = Entry::find('684c5e10-5e5b-4cbf-9b47-6df857051cdc');
    $user = User::find('9eaf5920-d432-4ef6-9798-a38dd21e2128');
    expect($user)->not->toBeNull();

    $marker = 'Saved through the authenticated CP for the local Git integration proof.';
    $values = $entry->blueprint()->fields()->addValues($entry->data()->all())->preProcess()->values();
    $this->actingAs($user)->patchJson(cp_route('collections.entries.update', [
        'collection' => 'pages',
        'entry' => $entry->id(),
    ]), [
        'title' => $entry->get('title'),
        'slug' => $entry->slug(),
        'content' => $marker,
        'published' => true,
        'seo' => $values->get('seo'),
    ])->assertOk()->assertJsonPath('saved', true);

    $after = $git(['rev-parse', 'HEAD']);
    $subject = $git(['log', '-1', '--format=%s']);
    expect($after)->not->toBe($before)
        ->and($subject)->toStartWith('[BOT] ')
        ->and($git(['--git-dir='.$remote, 'rev-parse', 'refs/heads/main']))->toBe($after)
        ->and($git(['--git-dir='.$remote, 'show', 'main:content/collections/pages/about.md']))->toContain($marker);

    $deploy = new Process(['bash', base_path('vendor/cottontail/statamic-kit/stubs/deploy.sh')], base_path(), [
        'FORGE_DEPLOY_MESSAGE' => $subject,
        'FORGE_SITE_PATH' => '/nonexistent-cottontail-git-proof',
        'FORGE_PHP' => '/nonexistent-cottontail-php',
        'FORGE_COMPOSER' => '/nonexistent-cottontail-composer',
    ]);
    $deploy->run();
    expect($deploy->getExitCode())->toBe(0)
        ->and($deploy->getOutput())->toContain('Content was committed on this server; nothing to deploy.');

    fwrite(STDOUT, json_encode([
        'cp_status' => 200,
        'before' => $before,
        'after' => $after,
        'remote_head' => $git(['--git-dir='.$remote, 'rev-parse', 'refs/heads/main']),
        'subject' => $subject,
        'deploy_exit' => $deploy->getExitCode(),
    ], JSON_PRETTY_PRINT).PHP_EOL);
});
