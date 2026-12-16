<?php
declare(strict_types=1);

namespace App\Services;

use PDO;

/**
 * Runs database/migrations/*.sql in filename order, once each, recording them in
 * schema_migrations. Migrations are additive (never drop business data).
 * MySQL DDL auto-commits, so each file should be idempotent (IF NOT EXISTS, INSERT IGNORE).
 */
final class Migrator
{
    public function __construct(private PDO $pdo, private string $dir = DATABASE_PATH . '/migrations')
    {
    }

    public function ensureTable(): void
    {
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (
            version VARCHAR(150) NOT NULL PRIMARY KEY,
            applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }

    /** @return list<string> migration names not yet applied */
    public function pending(): array
    {
        $this->ensureTable();
        $applied = $this->pdo->query('SELECT version FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
        $files = glob($this->dir . '/*.sql') ?: [];
        sort($files, SORT_STRING);
        $pending = [];
        foreach ($files as $f) {
            $name = basename($f, '.sql');
            if (!in_array($name, $applied, true)) {
                $pending[] = $name;
            }
        }
        return $pending;
    }

    /** @return list<string> applied migration names */
    public function migrate(): array
    {
        $done = [];
        foreach ($this->pending() as $name) {
            $sql = (string) file_get_contents($this->dir . '/' . $name . '.sql');
            foreach (self::splitStatements($sql) as $stmt) {
                try {
                    $this->pdo->exec($stmt);
                } catch (\PDOException $e) {
                    throw new \RuntimeException("Migration $name failed: " . $e->getMessage() . "\nStatement: " . substr($stmt, 0, 300), 0, $e);
                }
            }
            $ins = $this->pdo->prepare('INSERT INTO schema_migrations (version) VALUES (?)');
            $ins->execute([$name]);
            $done[] = $name;
        }
        return $done;
    }

    /** Split a SQL file into statements (handles quotes and -- / # / block comments; no DELIMITER support). */
    public static function splitStatements(string $sql): array
    {
        $out = [];
        $buf = '';
        $len = strlen($sql);
        $quote = null;
        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            $next = $sql[$i + 1] ?? '';
            if ($quote !== null) {
                $buf .= $ch;
                if ($ch === '\\' && $quote !== '`') {
                    $buf .= $next;
                    $i++;
                } elseif ($ch === $quote) {
                    $quote = null;
                }
                continue;
            }
            if ($ch === '-' && $next === '-' && (($sql[$i + 2] ?? ' ') === ' ' || ($sql[$i + 2] ?? '') === "\n" || ($sql[$i + 2] ?? '') === "\r")) {
                $nl = strpos($sql, "\n", $i);
                $i = $nl === false ? $len : $nl;
                $buf .= "\n";
                continue;
            }
            if ($ch === '#') {
                $nl = strpos($sql, "\n", $i);
                $i = $nl === false ? $len : $nl;
                $buf .= "\n";
                continue;
            }
            if ($ch === '/' && $next === '*') {
                $end = strpos($sql, '*/', $i + 2);
                $i = $end === false ? $len : $end + 1;
                continue;
            }
            if ($ch === '\'' || $ch === '"' || $ch === '`') {
                $quote = $ch;
                $buf .= $ch;
                continue;
            }
            if ($ch === ';') {
                if (trim($buf) !== '') {
                    $out[] = trim($buf);
                }
                $buf = '';
                continue;
            }
            $buf .= $ch;
        }
        if (trim($buf) !== '') {
            $out[] = trim($buf);
        }
        return $out;
    }
}
