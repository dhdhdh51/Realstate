<?php

declare(strict_types=1);

namespace App\Core\Schema;

use App\Core\Database;

class Migrator
{
    public function run(): array
    {
        $db = Database::instance();
        $builder = new SchemaBuilder();
        $blueprints = (require DATABASE_PATH . '/schema.php')();

        $created = [];
        foreach ($blueprints as $bp) {
            /** @var Blueprint $bp */
            $db->pdo()->exec($builder->create($bp));
            foreach ($builder->indexes($bp) as $idxSql) {
                try {
                    $db->pdo()->exec($idxSql);
                } catch (\Throwable) {
                    // Index may already exist on MySQL (no IF NOT EXISTS pre-8) — ignore.
                }
            }
            $created[] = $bp->table;
        }
        return $created;
    }

    public function fresh(): array
    {
        $db = Database::instance();
        $blueprints = (require DATABASE_PATH . '/schema.php')();

        if ($db->driver() === 'sqlite') {
            $db->pdo()->exec('PRAGMA foreign_keys = OFF');
        } else {
            $db->pdo()->exec('SET FOREIGN_KEY_CHECKS = 0');
        }

        foreach (array_reverse($blueprints) as $bp) {
            $db->pdo()->exec("DROP TABLE IF EXISTS `{$bp->table}`");
        }

        if ($db->driver() === 'sqlite') {
            $db->pdo()->exec('PRAGMA foreign_keys = ON');
        } else {
            $db->pdo()->exec('SET FOREIGN_KEY_CHECKS = 1');
        }

        return $this->run();
    }
}
