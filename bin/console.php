<?php

declare(strict_types=1);

/**
 * Command-line installer / maintenance tool.
 *
 *   php bin/console.php install      Fresh schema + seed (drops existing tables)
 *   php bin/console.php migrate      Create tables (keep data)
 *   php bin/console.php seed         Seed default + sample data
 *   php bin/console.php seed:core    Seed default data only (no demo records)
 *   php bin/console.php attendance:auto-absent  Mark absentees for today
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Core\Schema\Migrator;

$command = $argv[1] ?? 'help';

function out(string $msg): void
{
    fwrite(STDOUT, $msg . PHP_EOL);
}

try {
    switch ($command) {
        case 'install':
            out('==> Dropping & creating schema...');
            $tables = (new Migrator())->fresh();
            out('    Created ' . count($tables) . ' tables.');
            out('==> Seeding data...');
            $summary = (require DATABASE_PATH . '/seed.php')(true);
            foreach ($summary as $k => $v) {
                out('    - ' . $k . ': ' . (is_scalar($v) ? $v : json_encode($v)));
            }
            out('==> Install complete.');
            out('    Boss login: boss@realestate.test / Boss@12345');
            break;

        case 'migrate':
            out('==> Creating schema (non-destructive)...');
            $tables = (new Migrator())->run();
            out('    Ensured ' . count($tables) . ' tables.');
            break;

        case 'seed':
            out('==> Seeding default + sample data...');
            $summary = (require DATABASE_PATH . '/seed.php')(true);
            out('    ' . json_encode($summary));
            break;

        case 'seed:core':
            out('==> Seeding default data only...');
            $summary = (require DATABASE_PATH . '/seed.php')(false);
            out('    ' . json_encode($summary));
            break;

        case 'attendance:auto-absent':
            $count = \App\Services\AttendanceService::markDailyAbsentees();
            out("==> Marked $count absentees for " . today());
            break;

        default:
            out('Real Estate Suite console');
            out('Usage: php bin/console.php [install|migrate|seed|seed:core|attendance:auto-absent]');
    }
} catch (\Throwable $e) {
    fwrite(STDERR, 'ERROR: ' . $e->getMessage() . PHP_EOL);
    fwrite(STDERR, $e->getFile() . ':' . $e->getLine() . PHP_EOL);
    exit(1);
}
