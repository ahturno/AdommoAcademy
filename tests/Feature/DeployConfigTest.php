<?php

// v6 deploy fail regression: render.yaml-এ DB_CONNECTION=sqlite থাকায়
// Blueprint sync dashboard-এর pgsql overwrite করেছিল, অথচ
// DB_DATABASE=postgres থেকে গিয়েছিল। স্থায়ী database Supabase Postgres,
// session-ও database-এ (cookie session = 400 header error)।
test('render.yaml keeps pgsql and database sessions', function () {
    $yaml = file_get_contents(base_path('render.yaml'));

    expect($yaml)
        ->toContain("key: DB_CONNECTION\n        value: pgsql")
        ->toContain("key: DB_DATABASE\n        value: postgres")
        ->toContain("key: DB_SSLMODE\n        value: require")
        ->toContain("key: SESSION_DRIVER\n        value: database")
        ->not->toContain('value: sqlite')
        ->not->toContain('value: cookie');
});

test('entrypoint guards force pgsql and database sessions', function () {
    $entrypoint = file_get_contents(base_path('docker-entrypoint.sh'));

    expect($entrypoint)
        ->toContain('DB_CONNECTION=pgsql')
        ->toContain('SESSION_DRIVER=database');
});

// v8: /admin 500 after redeploy. A random APP_KEY per boot invalidated
// Livewire snapshot checksums on already-open pages, and eager dashboard
// widgets peaked near the 128M PHP limit on the small free container.
test('entrypoint derives a stable APP_KEY instead of a random one per boot', function () {
    $entrypoint = file_get_contents(base_path('docker-entrypoint.sh'));

    expect($entrypoint)
        ->toContain('hash("sha256"')
        ->not->toContain('random_bytes');
});

test('docker image has opcache, enough memory and few apache workers', function () {
    $dockerfile = file_get_contents(base_path('Dockerfile'));

    expect($dockerfile)
        ->toContain('opcache')
        ->toContain('memory_limit=256M')
        ->toContain('MaxRequestWorkers 3');
});

test('dashboard widgets are lazy-loaded', function () {
    foreach (glob(app_path('Filament/Widgets/*.php')) as $file) {
        expect(file_get_contents($file))->not->toContain('$isLazy = false');
    }
});

test('health endpoint proves the database answers', function () {
    $this->get('/health')->assertOk()->assertJson(['status' => 'ok', 'db' => 'ok']);
});

test('notifications data column is json so the Filament bell query works on Postgres', function () {
    // Regression: data was text; Filament queries "data"->>'format', which
    // PostgreSQL rejects (text ->> unknown) -> 500 on every admin page
    // after login, while SQLite tests stayed green.
    $create = file_get_contents(database_path('migrations/2026_12_23_000020_create_notifications_table.php'));
    expect($create)->toContain("json('data')")
        ->and($create)->not->toContain("text('data')");

    $fix = database_path('migrations/2026_12_23_000021_fix_notifications_data_jsonb.php');
    expect(file_exists($fix))->toBeTrue()
        ->and(file_get_contents($fix))->toContain('TYPE jsonb');
});

// Render free sleeps after 15 min and 502s on wake/deploy. Prepared
// always-on free alternatives: Northflank Sandbox (primary) and
// Fly.io Free plan (fallback). Both keep Supabase Postgres and
// database sessions; secrets must never be committed in these files.
test('northflank and fly configs keep pgsql, database sessions and no secrets', function () {
    $northflank = json_decode(file_get_contents(base_path('deploy/northflank-service.json')), true);
    $fly = file_get_contents(base_path('fly.toml'));

    expect($northflank['runtimeEnvironment'])
        ->toMatchArray([
            'PORT' => '8080',
            'DB_CONNECTION' => 'pgsql',
            'DB_DATABASE' => 'postgres',
            'DB_SSLMODE' => 'require',
            'SESSION_DRIVER' => 'database',
        ])
        ->not->toHaveKeys(['DB_PASSWORD', 'ADMIN_PASSWORD', 'APP_KEY'])
        ->and($northflank['ports'][0]['internalPort'])->toBe(8080)
        ->and($fly)
        ->toContain('DB_CONNECTION = "pgsql"')
        ->toContain('SESSION_DRIVER = "database"')
        ->toContain('auto_stop_machines = "off"')
        ->toContain('min_machines_running = 1')
        ->not->toContain('DB_PASSWORD =')
        ->not->toContain('ADMIN_PASSWORD =');
});
