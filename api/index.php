<?php

// Vercel's application directory is read-only at runtime.
$runtimePath = sys_get_temp_dir().'/hanzi-laravel';
if (! is_dir($runtimePath.'/views') && ! mkdir($runtimePath.'/views', 0700, true) && ! is_dir($runtimePath.'/views')) {
    throw new RuntimeException('Unable to create Laravel runtime directory.');
}

foreach ([
    'APP_CONFIG_CACHE' => $runtimePath.'/config.php',
    'APP_EVENTS_CACHE' => $runtimePath.'/events.php',
    'APP_PACKAGES_CACHE' => $runtimePath.'/packages.php',
    'APP_ROUTES_CACHE' => $runtimePath.'/routes.php',
    'APP_SERVICES_CACHE' => $runtimePath.'/services.php',
    'VIEW_COMPILED_PATH' => $runtimePath.'/views',
] as $name => $value) {
    putenv($name.'='.$value);
    $_ENV[$name] = $value;
    $_SERVER[$name] = $value;
}

// Public Vercel requests terminate HTTPS at its proxy.
if (getenv('VERCEL') === '1') {
    $_SERVER['HTTPS'] = 'on';
    $_SERVER['SERVER_PORT'] = 443;
}

require __DIR__.'/../public/index.php';
