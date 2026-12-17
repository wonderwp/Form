<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}

$candidates = [
    dirname(__DIR__, 3) . '/autoload.php',
    dirname(__DIR__) . '/vendor/autoload.php',
];

$autoload = null;
foreach ($candidates as $candidate) {
    if (is_file($candidate)) {
        $autoload = $candidate;
        break;
    }
}

if ($autoload === null) {
    fwrite(STDERR, "Unable to locate Composer autoload.php for wonderwp/form unit tests.\n");
    exit(1);
}

require_once $autoload;
require_once __DIR__ . '/stub-wordpress.php';
require_once __DIR__ . '/stub-form-view.php';

// Mirrors init.php's registration, which only runs inside WordPress: the custom rule
// namespace (v::wpNonce(), v::wpTerm()) must also be available to the unit tests.
if (method_exists(\Respect\Validation\Factory::class, 'getDefaultInstance')) {
    \Respect\Validation\Factory::setDefaultInstance(
        \Respect\Validation\Factory::getDefaultInstance()
            ->withRuleNamespace('WonderWp\\Component\\Form\\Validation\\Rules')
            ->withExceptionNamespace('WonderWp\\Component\\Form\\Validation\\Exceptions')
    );
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'WonderWp\\Component\\Form\\Tests\\';
    if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});
