<?php

declare(strict_types=1);

const TEST_ENV = 'util-test';

$root = dirname(__DIR__);
chdir($root);

$command = $argv[1] ?? 'serve';
$arguments = array_slice($argv, 2);
if (in_array($command, ['help', '-h', '--help'], true)) {
    echo "php util-scripts/dev.php serve [port]\n";
    echo "php util-scripts/dev.php test [Artisan test arguments]\n";
    exit(0);
}

if (! in_array($command, ['serve', 'test'], true)) {
    fail('Unknown command. Use serve, test, or help.');
}

if (PHP_VERSION_ID < 80500 || ! extension_loaded('pdo_sqlite')) {
    fail('Install PHP 8.5 or later with pdo_sqlite enabled.');
}

$wizard = $command === 'serve' && in_array('--wizard', $arguments, true);
$arguments = array_values(array_diff($arguments, ['--wizard']));
$port = 8000;
if ($command === 'serve') {
    $port = filter_var($arguments[0] ?? $port, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1024, 'max_range' => 65535],
    ]);
    if ($port === false || count($arguments) > 1) {
        fail('Usage: php util-scripts/dev.php serve [port from 1024 to 65535]');
    }
}

if (! is_file('vendor/autoload.php')) {
    installDependencies();
}

if (is_file('bootstrap/cache/config.php') || is_file(getenv('APP_CONFIG_CACHE') ?: '.missing-config-cache')) {
    fail('Cached Laravel configuration detected. Clear it with php artisan config:clear before using these scripts.');
}

if ($command === 'test') {
    $environment = array_replace(getenv(), [
        'APP_ENV' => 'testing',
        'APP_KEY' => freshKey(),
        'DB_CONNECTION' => 'sqlite',
        'DB_DATABASE' => ':memory:',
        'DB_URL' => '',
        'SESSION_DRIVER' => 'array',
        'CACHE_STORE' => 'array',
        'QUEUE_CONNECTION' => 'sync',
        'MAIL_MAILER' => 'array',
    ]);
    exit(runArtisan(['test', ...$arguments], $environment));
}

$database = $root.DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.($wizard ? 'util-wizard.sqlite' : 'util-test.sqlite');
$envFile = '.env.'.TEST_ENV;

if (! is_file($envFile)) {
    $env = [
        'APP_NAME=Clyra',
        'APP_ENV='.TEST_ENV,
        'APP_KEY='.freshKey(),
        'APP_DEBUG=true',
        'DB_CONNECTION=sqlite',
        'DB_DATABASE=database/util-test.sqlite',
        'DB_URL=',
        'SESSION_DRIVER=file',
        'CACHE_STORE=array',
        'QUEUE_CONNECTION=sync',
        'MAIL_MAILER=log',
        'FILESYSTEM_DISK=local',
    ];
    if (file_put_contents($envFile, implode(PHP_EOL, $env).PHP_EOL, LOCK_EX) === false) {
        fail('Could not create the local test environment.');
    }
}

if (! is_file($database) && ! touch($database)) {
    fail('Could not create the isolated SQLite database.');
}

$url = "http://127.0.0.1:$port";
$environment = array_replace(getenv(), [
    'APP_ENV' => TEST_ENV,
    'APP_URL' => $url,
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => $database,
    'DB_URL' => '',
    'APP_CONFIG_CACHE' => $root.'/bootstrap/cache/config-util-test.php',
    'SESSION_COOKIE' => $wizard ? 'clyra_wizard_session' : 'clyra_util_test_session',
    'SESSION_DRIVER' => 'file',
    'CACHE_STORE' => 'array',
    'QUEUE_CONNECTION' => 'sync',
    'MAIL_MAILER' => 'log',
    'FILESYSTEM_DISK' => 'local',
]);
if (is_file($environment['APP_CONFIG_CACHE'])) {
    fail('Cached test configuration detected. Clear it before using the test server.');
}

$result = runArtisan(['migrate', '--env='.TEST_ENV, '--no-interaction'], $environment);
if ($result !== 0) {
    exit($result);
}

if ($wizard) {
    $db = new PDO('sqlite:'.$database);
    if (! $db->query('select installed_at from installation where id=1')->fetchColumn()) {
        echo '初始化凭据：';
        if (runArtisan(['clyra:setup-token', '--env='.TEST_ENV], $environment) !== 0) {
            exit(1);
        }
    }
} else {
    $result = runArtisan(['db:seed', '--class=TestLoginSeeder', '--env='.TEST_ENV, '--no-interaction'], $environment);
    if ($result !== 0) {
        exit($result);
    }
}

$environment['PHP_INI_SCAN_DIR'] = (getenv('PHP_INI_SCAN_DIR') ?: '').PATH_SEPARATOR.__DIR__;

echo "Clyra test server: $url (Ctrl+C to stop)\n";
exit(runArtisan([
    'serve', '--env='.TEST_ENV, '--host=127.0.0.1', '--port='.$port, '--tries=0', '--no-reload',
], $environment));

function installDependencies(): void
{
    echo "Installing Composer dependencies…\n";
    $arguments = 'install --no-interaction --prefer-dist';
    $cache = __DIR__.DIRECTORY_SEPARATOR.'.composer-cache';
    $composer = $cache.DIRECTORY_SEPARATOR.'composer.phar';

    if (is_file($composer)) {
        $result = runPhp([$composer, ...explode(' ', $arguments)]);
    } else {
        $lookup = PHP_OS_FAMILY === 'Windows' ? 'where.exe composer 2>NUL' : 'command -v composer 2>/dev/null';
        exec($lookup, $matches, $available);
        if ($available === 0) {
            passthru('composer '.$arguments, $result);
        } else {
            downloadComposer($cache);
            $result = runPhp([$composer, ...explode(' ', $arguments)]);
        }
    }

    if ($result !== 0 || ! is_file('vendor/autoload.php')) {
        fail('Composer could not install the project dependencies. See the error above.', $result ?: 1);
    }
}

function downloadComposer(string $cache): void
{
    echo "Composer was not found on PATH. Downloading it for this project…\n";
    $context = stream_context_create(['http' => ['timeout' => 45]]);
    $checksum = @file_get_contents('https://composer.github.io/installer.sig', context: $context);
    $content = @file_get_contents('https://getcomposer.org/installer', context: $context);
    if ($checksum === false || $content === false || ! hash_equals(trim($checksum), hash('sha384', $content))) {
        fail('Could not download and verify the Composer installer. Check PHP HTTPS support, or install Composer from https://getcomposer.org/download/ and retry.');
    }

    if (! is_dir($cache) && ! mkdir($cache, 0700) && ! is_dir($cache)) {
        fail('Could not create the Composer cache.');
    }
    $installer = tempnam($cache, 'setup-');
    if ($installer === false) {
        fail('Could not create a temporary Composer installer.');
    }

    try {
        $result = file_put_contents($installer, $content) === strlen($content)
            ? runPhp([$installer, '--install-dir='.$cache, '--filename=composer.phar'])
            : 1;
    } finally {
        unlink($installer);
    }

    if ($result !== 0 || ! is_file($cache.DIRECTORY_SEPARATOR.'composer.phar')) {
        fail('Composer setup failed. See the error above.', $result ?: 1);
    }
}

function freshKey(): string
{
    return 'base64:'.base64_encode(random_bytes(32));
}

function runArtisan(array $arguments, array $environment): int
{
    return runPhp(['artisan', ...$arguments], $environment);
}

function runPhp(array $arguments, ?array $environment = null): int
{
    $process = proc_open(
        [PHP_BINARY, ...$arguments],
        [STDIN, STDOUT, STDERR],
        $pipes,
        env_vars: $environment,
    );

    if (! is_resource($process)) {
        fail('Could not start PHP.');
    }

    return proc_close($process);
}

function fail(string $message, int $code = 1): never
{
    fwrite(STDERR, $message.PHP_EOL);
    exit($code);
}
