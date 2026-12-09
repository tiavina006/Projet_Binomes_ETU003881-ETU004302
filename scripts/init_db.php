#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Initialise la base SQLite a partir de sql/schema.sql puis des seeds.
 * Usage: php scripts/init_db.php
 */

$projectRoot = dirname(__DIR__);
$ds = DIRECTORY_SEPARATOR;

require $projectRoot . $ds . 'vendor' . $ds . 'autoload.php';

use App\Utils\Config;
use App\Utils\Env;

function out(string $message): void
{
    echo $message . PHP_EOL;
}

function fail(string $message, int $code = 1): void
{
    fwrite(STDERR, '[ERREUR] ' . $message . PHP_EOL);
    exit($code);
}

try {
    Env::load($projectRoot . $ds . '.env');

    $configFile = $projectRoot . $ds . 'app' . $ds . 'config' . $ds . 'config.php';
    if (!is_file($configFile)) {
        $configFile = $projectRoot . $ds . 'app' . $ds . 'config' . $ds . 'config_sample.php';
    }
    if (!is_file($configFile)) {
        fail('Aucun fichier de configuration trouve (config.php/config_sample.php).');
    }

    $fileConfig = require $configFile;
    if (!is_array($fileConfig)) {
        fail('Le fichier de configuration doit retourner un tableau.');
    }

    $config = new Config(Config::mergeEnv($fileConfig, $_ENV));
    $driver = strtolower((string) $config->get('database.driver', 'sqlite'));
    if ($driver !== 'sqlite') {
        fail('scripts/init_db.php supporte uniquement SQLite (driver actuel: ' . $driver . ').');
    }

    $dbPath = (string) $config->get('database.file_path', $projectRoot . $ds . 'database.sqlite');
    $dbDir = dirname($dbPath);
    if (!is_dir($dbDir) && !mkdir($dbDir, 0775, true) && !is_dir($dbDir)) {
        fail('Impossible de creer le dossier de base de donnees: ' . $dbDir);
    }

    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');

    $schemaFile = $projectRoot . $ds . 'sql' . $ds . 'schema.sql';
    if (!is_file($schemaFile)) {
        fail('Fichier schema introuvable: ' . $schemaFile);
    }
    $schemaSql = file_get_contents($schemaFile);
    if ($schemaSql === false || trim($schemaSql) === '') {
        fail('Schema vide ou illisible: ' . $schemaFile);
    }

    $seedFiles = [
        $projectRoot . $ds . 'sql' . $ds . 'seed_users.sql',
        $projectRoot . $ds . 'sql' . $ds . 'seed_customers.sql',
        $projectRoot . $ds . 'sql' . $ds . 'seed_trips.sql',
        $projectRoot . $ds . 'sql' . $ds . 'seed_orders.sql',
    ];

    $pdo->beginTransaction();
    $pdo->exec($schemaSql);
    out('Schema applique: sql/schema.sql');

    $appliedSeeds = 0;
    foreach ($seedFiles as $seedFile) {
        if (!is_file($seedFile)) {
            continue;
        }
        $seedSql = file_get_contents($seedFile);
        if ($seedSql === false || trim($seedSql) === '') {
            out('Seed ignore (vide): ' . basename($seedFile));
            continue;
        }

        // Garde-fou idempotence simple: seed_customers uniquement si table vide.
        $base = basename($seedFile);
        if ($base === 'seed_customers.sql') {
            $count = (int) $pdo->query('SELECT COUNT(*) FROM clients')->fetchColumn();
            if ($count > 0) {
                out('Seed ignore (clients deja presents): ' . $base);
                continue;
            }
        }

        if ($base === 'seed_trips.sql') {
            $count = (int) $pdo->query('SELECT COUNT(*) FROM trajets')->fetchColumn();
            if ($count > 0) {
                out('Seed ignore (trajets deja presents): ' . $base);
                continue;
            }
        }

        $pdo->exec($seedSql);
        out('Seed applique: ' . $base);
        $appliedSeeds++;
    }

    $pdo->commit();
    out('Base initialisee avec succes: ' . $dbPath);
    out('Seeds appliques: ' . $appliedSeeds);
    exit(0);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fail($e->getMessage());
}
