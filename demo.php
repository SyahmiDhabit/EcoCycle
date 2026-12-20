<?php

/** Local-only demo launcher. Run: php demo.php */

use App\Services\DemoDatabase;
use Illuminate\Contracts\Console\Kernel;
use Symfony\Component\Process\Process;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$directory = __DIR__.'/storage/app/private/demo';
if (is_link($directory)) {
    throw new RuntimeException('The demo directory must not be a symbolic link.');
}
if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
    throw new RuntimeException('Unable to create the private demo directory.');
}
$credentialsPath = $directory.'/credentials.json';
if (! is_file($credentialsPath)) {
    file_put_contents($credentialsPath, json_encode([
        'password' => 'EcoDemo!'.bin2hex(random_bytes(6)),
        'key' => 'base64:'.base64_encode(random_bytes(32)),
    ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), LOCK_EX);
}
$credentials = json_decode(file_get_contents($credentialsPath), true, flags: JSON_THROW_ON_ERROR);
$database = $directory.'/ecocycle-demo.sqlite';
if (is_link($database)) {
    throw new RuntimeException('The demo database must not be a symbolic link.');
}
if (! is_file($database)) {
    touch($database);
}
$variables = [
    'APP_ENV' => 'demo', 'APP_DEBUG' => 'false', 'APP_KEY' => $credentials['key'],
    'APP_URL' => 'http://127.0.0.1:8020', 'ECOCYCLE_DEMO' => 'true',
    'ECOCYCLE_DEMO_PASSWORD' => $credentials['password'],
    'APP_CONFIG_CACHE' => 'storage/app/private/demo/config.php', 'APP_ROUTES_CACHE' => 'storage/app/private/demo/routes.php',
    'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $database, 'DB_URL' => '',
    'MAIL_MAILER' => 'array', 'CACHE_STORE' => 'array', 'QUEUE_CONNECTION' => 'sync',
    'SESSION_DRIVER' => 'file', 'SESSION_COOKIE' => 'ecocycle_local_demo',
    'SESSION_DOMAIN' => '', 'SESSION_SECURE_COOKIE' => 'false',
    'ECOCYCLE_ADMIN_EMAIL' => 'admin@ecocycle.test', 'ECOCYCLE_ADMIN_USERNAME' => 'demo_admin',
    'ECOCYCLE_ADMIN_PASSWORD' => $credentials['password'],
    'STRIPE_KEY' => '', 'STRIPE_SECRET' => '', 'STRIPE_WEBHOOK_SECRET' => '',
    'GEMINI_API_KEY' => '', 'GOOGLE_MAPS_API_KEY' => '',
];
foreach ($variables as $key => $value) {
    putenv($key.'='.$value);
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}

require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
DemoDatabase::assertIsolated();
if ($kernel->call('migrate', ['--database' => 'sqlite', '--force' => false]) !== 0) {
    echo $kernel->output();
    exit(1);
}
echo $kernel->output();
if ($kernel->call('db:seed', ['--class' => Database\Seeders\LocalDemoSeeder::class, '--force' => false]) !== 0) {
    echo $kernel->output();
    exit(1);
}
echo $kernel->output();
echo "\nLocal demo: http://127.0.0.1:8020/login\n";
echo "Admin: admin@ecocycle.test\nBuyer: buyer@ecocycle.test\nSeller: seller@ecocycle.test\n";
echo 'Local demo password: '.$credentials['password']."\n";
if (in_array('--prepare', $argv, true)) {
    exit(0);
}

$process = new Process([PHP_BINARY, '-S', '127.0.0.1:8020', '-t', __DIR__.'/public', __DIR__.'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'], __DIR__.'/public');
$process->setTimeout(null);
$process->run(function (string $type, string $buffer): void {
    echo $buffer;
});
exit($process->getExitCode() ?? 1);
