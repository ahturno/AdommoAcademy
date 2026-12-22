<?php

it('never stores the session in a browser cookie in production config', function () {
    $render = file_get_contents(base_path('render.yaml'));
    $entrypoint = file_get_contents(base_path('docker-entrypoint.sh'));
    $dockerfile = file_get_contents(base_path('Dockerfile'));
    $envExample = file_get_contents(base_path('.env.example'));

    // Cookie sessions grow past Apache's header limit -> 400 on every page.
    expect($render)->toContain("SESSION_DRIVER\n        value: database")
        ->and($render)->not->toContain('value: cookie')
        ->and($envExample)->toContain('SESSION_DRIVER=database')
        // Entrypoint overrides a stale dashboard value before config:cache.
        ->and($entrypoint)->toContain('SESSION_DRIVER=database')
        ->and(strpos($entrypoint, 'SESSION_DRIVER=database'))
            ->toBeLessThan(strpos($entrypoint, 'php artisan config:cache'))
        // Oversized legacy cookies can still reach Laravel once and be replaced.
        ->and($dockerfile)->toContain('LimitRequestFieldSize 65536')
        ->and($entrypoint)->toContain('LimitRequestFieldSize 65536');
});
