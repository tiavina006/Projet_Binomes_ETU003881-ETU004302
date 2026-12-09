<?php

/**
 * Services + Dice DI wiring.
 *
 * Bootstrap (web) provides:
 *   @var \flight\Engine $app
 *   @var \App\Utils\Config      $config
 *   @var string                 $projectRoot
 *   @var string                 $ds
 *   @var string                 $nonce
 *
 * Runway 1.x also requires this file after loading config.php, with $config as
 * the raw array and no $app. Skip full wiring in that CLI context.
 */

use App\Utils\AuditLog;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use App\Utils\Mailer;
use App\Utils\MailerInterface;
use Dice\Dice;
use flight\database\SimplePdo;
use flight\debug\tracy\TracyExtensionLoader;
use flight\Engine;
use flight\Session;
use Tracy\Debugger;

// Runway loads config.php then services.php for config:get/set. No Engine yet.
if (!isset($app) || !($app instanceof Engine) || !($config instanceof Config)) {
    return;
}

// ---------------------------------------------------------------------------
// Tracy
// ---------------------------------------------------------------------------
$logDir = $projectRoot . $ds . 'app' . $ds . 'log';
if (!is_dir($logDir)) {
    mkdir($logDir, 0775, true);
}

if ($config->isDebug()) {
    Debugger::enable(Debugger::Development);
} else {
    Debugger::enable(Debugger::Production);
}
Debugger::$logDirectory = $logDir;
Debugger::$strictMode = true;

if (Debugger::$showBar === true && PHP_SAPI !== 'cli' && class_exists(TracyExtensionLoader::class)) {
    new TracyExtensionLoader($app);
}

// ---------------------------------------------------------------------------
// Database (SimplePdo) — optional if driver is empty
// ---------------------------------------------------------------------------
$db = null;
if (DatabaseFactory::isEnabled($config)) {
    $db = DatabaseFactory::create($config);
    // Optional Flight::db() for ecosystem code; app layer should inject SimplePdo
    $app->map('db', function () use ($db) {
        return $db;
    });
}

// ---------------------------------------------------------------------------
// Session (flightphp/session)
// ---------------------------------------------------------------------------
$sessionOptions = [
    'prefix' => (string) $config->get('session.prefix', 'flight_sess_'),
    'auto_commit' => true,
];
$savePath = $config->get('session.save_path');
if ($savePath !== null && $savePath !== '') {
    $sessionOptions['save_path'] = (string) $savePath;
}
// Defer session start on CLI
if (PHP_SAPI === 'cli') {
    $sessionOptions['start_session'] = false;
} else {
    $sessionLifetime = (int) $config->get('session.lifetime', 7200);
    $sessionLifetime = $sessionLifetime > 0 ? $sessionLifetime : 7200;
    $secureCookie = $config->get('session.cookie_secure', false) === true;
    session_set_cookie_params([
        'lifetime' => $sessionLifetime,
        'path' => $config->baseUrl(),
        'secure' => $secureCookie,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

$session = new Session($sessionOptions);

// ---------------------------------------------------------------------------
// Transactional e-mail + audit journal
// ---------------------------------------------------------------------------
$mailer = new Mailer($config);

$auditLog = null;
if ($db instanceof SimplePdo) {
    $auditLog = new AuditLog($app, $db, $session);
}

$auth = [
    'authenticated' => $session->get('auth.user_id') !== null,
    'name' => (string) $session->get('auth.name', ''),
    'role' => (string) $session->get('auth.role', ''),
];
$flash = $session->get('flash');
$flash = is_array($flash) ? $flash : null;
if ($flash !== null) {
    $session->delete('flash');
}
$csrfToken = (string) $session->get('csrf_token', '');
if ($csrfToken === '') {
    $csrfToken = bin2hex(random_bytes(32));
    $session->set('csrf_token', $csrfToken);
}

// ---------------------------------------------------------------------------
// Native PHP views (Flight View) + layout wrapper
// ---------------------------------------------------------------------------
$app->view()->set('csp_nonce', $nonce);
$app->view()->set('app_env', $config->env());
$app->view()->set('base_url', $config->baseUrl());
$app->view()->set('auth', $auth);
$app->view()->set('flash', $flash);
$app->view()->set('csrf_token', $csrfToken);

// Map Flight render → PHP template rendered inside layout.php.
// Use ['layout' => false] to render a bare template (e.g. partials).
$app->map('render', function (string $template, array $data = []) use ($app) {
    $useLayout = true;
    if (array_key_exists('layout', $data)) {
        $useLayout = $data['layout'] !== false;
        unset($data['layout']);
    }

    if ($useLayout) {
        $content = $app->view()->fetch($template, $data);
        $app->view()->render('layout', array_merge($data, ['content' => $content]));
        return;
    }

    $app->view()->render($template, $data);
});

// ---------------------------------------------------------------------------
// Dice + Engine substitutions (required — see Flight DI docs)
// ---------------------------------------------------------------------------
$container = new Dice();

// Critical: reuse the same Engine instance; do not construct a new one
$substitutions = [
    Engine::class => $app,
    Config::class => $config,
    Session::class => $session,
    MailerInterface::class => $mailer,
];

if ($db instanceof SimplePdo) {
    $substitutions[SimplePdo::class] = $db;
}

if ($auditLog instanceof AuditLog) {
    $substitutions[AuditLog::class] = $auditLog;
}

$container = $container->addRule('*', [
    'substitutions' => $substitutions,
]);

// Shared rules for classes resolved by name (belt + suspenders)
$container = $container->addRule(Config::class, ['shared' => true]);
$container = $container->addRule(Session::class, ['shared' => true]);
if ($db instanceof SimplePdo) {
    $container = $container->addRule(SimplePdo::class, ['shared' => true]);
}

$app->registerContainerHandler(function ($class, $params) use ($container) {
    return $container->create($class, $params);
});

// Helper for non-route code: $app->make(SomeClass::class)
$app->map('make', function ($class, $params = []) use ($container) {
    return $container->create($class, $params);
});
