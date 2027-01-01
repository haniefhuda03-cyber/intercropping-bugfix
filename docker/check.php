<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

chdir('/srv/app');
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$mode = $argv[1] ?? '';

function ensure(bool $ok, string $reason): void
{
    if (! $ok) {
        fwrite(STDERR, $reason.PHP_EOL);
        exit(1);
    }
}

if (str_starts_with($mode, 'init-')) {
    ensure($app->isProduction() && ! config('app.debug') && config('session.secure'), 'Unsafe runtime');
    ensure((bool) filter_var(getenv('WEB_HOST'), FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME), 'Invalid web host');
    $key = (string) config('app.key');
    ensure(str_starts_with($key, 'base64:') && strlen(base64_decode(substr($key, 7), true) ?: '') === 32, 'Invalid application key');
    if ($mode === 'init-migrate') {
        exit(0);
    }
    $migrator = app('migrator');
    ensure($migrator->repositoryExists() && ! array_diff(
        array_keys($migrator->getMigrationFiles(database_path('migrations'))),
        $migrator->getRepository()->getRan()
    ), 'Run the migration service first');
    if ($mode === 'init-worker') {
        ensure(config('mqtt.tls') && config('mqtt.persistent_session') && is_readable(config('mqtt.ca')), 'Invalid MQTT settings');
    }
    exit(0);
}

if ($mode === 'web') {
    $host = getenv('WEB_HOST');
    $curl = curl_init('https://'.$host.':8443/login');
    curl_setopt_array($curl, [
        CURLOPT_RESOLVE => [$host.':8443:127.0.0.1'],
        CURLOPT_HTTPHEADER => ['Host: '.parse_url(config('app.url'), PHP_URL_HOST).':'.getenv('WEB_PORT')],
        CURLOPT_CAINFO => '/run/secrets/tls_chain',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
    ]);
    ensure(curl_exec($curl) !== false && curl_getinfo($curl, CURLINFO_RESPONSE_CODE) === 200, 'HTTPS login unavailable');
    ensure(is_file('public/build/manifest.json'), 'Missing assets');
} elseif ($mode === 'worker') {
    ensure(Cache::has('mqtt:heartbeat'), 'Broker disconnected');
    $file = storage_path('app/mqtt-'.config('mqtt.prefix').'.sqlite');
    ensure(is_file($file), 'Missing inbox');
    $db = new PDO('sqlite:'.$file);
    ensure($db->query('SELECT count(*) FROM pending')->fetchColumn() < 20, 'Telemetry backlog');
} else {
    exit(64);
}
ensure((int) DB::selectOne('SELECT 1 AS ok')->ok === 1, 'Database unavailable');
