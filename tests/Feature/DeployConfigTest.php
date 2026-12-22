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
