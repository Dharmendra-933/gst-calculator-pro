<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\Logger;
use PDO;

/**
 * Database backups as gzip-compressed SQL, written to storage/backups (outside the web root).
 * Rows are streamed with an unbuffered query and written in batches, so memory stays small
 * on shared hosting. The output imports with phpMyAdmin (Import accepts .sql.gz) or the mysql CLI.
 */
final class Backup
{
    private const BATCH = 200;

    public static function dir(): string
    {
        return STORAGE_PATH . '/backups';
    }

    /** @return array{id:int, filename:string, size:int, tables:int, rows:int} */
    public static function create(string $trigger, ?int $userId = null): array
    {
        if (!in_array($trigger, ['manual', 'scheduled', 'pre_update'], true)) {
            throw new \InvalidArgumentException('Invalid backup trigger.');
        }
        if (!function_exists('gzopen')) {
            throw new \RuntimeException('The PHP zlib extension is required for backups.');
        }
        @set_time_limit(300);
        $dir = self::dir();
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new \RuntimeException('Cannot create storage/backups.');
        }
        $filename = 'db-' . date('Ymd-His') . '-' . $trigger . '-' . bin2hex(random_bytes(4)) . '.sql.gz';
        $id = Database::insert('backups', ['filename' => $filename, 'trigger_type' => $trigger, 'status' => 'running', 'created_by' => $userId]);
        $path = $dir . '/' . $filename;
        $tables = 0;
        $rows = 0;
        try {
            // Separate, unbuffered connection so big tables are streamed instead of loaded into memory.
            $pdo = Database::connect((array) Config::get('db'));
            $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
            $gz = gzopen($path, 'wb6');
            if ($gz === false) {
                throw new \RuntimeException('Cannot write the backup file.');
            }
            $w = static function (string $s) use ($gz): void {
                if (gzwrite($gz, $s) === false) {
                    throw new \RuntimeException('Writing the backup failed (disk full?).');
                }
            };
            $w("-- " . brand() . ' / ' . brand('product') . ' database backup' . "\n-- Created " . date('c') . ', app version ' . app_version()
                . "\n-- Restore: phpMyAdmin > Import (this .sql.gz file), or: gunzip < file.sql.gz | mysql -u USER -p DBNAME\n\n"
                . "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\nSET time_zone='+05:30';\n\n");

            $names = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM);
            foreach ($names as [$table]) {
                if (!preg_match('/^[A-Za-z0-9_]+$/', (string) $table)) {
                    continue;
                }
                $tables++;
                $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM)[1];
                $w("DROP TABLE IF EXISTS `$table`;\n" . $create . ";\n\n");
                $stmt = $pdo->query("SELECT * FROM `$table`");
                $batch = [];
                $cols = null;
                while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
                    $cols ??= '(`' . implode('`,`', array_keys($row)) . '`)';
                    $batch[] = '(' . implode(',', array_map(static fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row)) . ')';
                    $rows++;
                    if (count($batch) >= self::BATCH) {
                        $w("INSERT INTO `$table` $cols VALUES\n" . implode(",\n", $batch) . ";\n");
                        $batch = [];
                    }
                }
                $stmt->closeCursor();
                if ($batch) {
                    $w("INSERT INTO `$table` $cols VALUES\n" . implode(",\n", $batch) . ";\n");
                }
                $w("\n");
            }
            $w("SET FOREIGN_KEY_CHECKS=1;\n-- End of backup\n");
            gzclose($gz);
            @chmod($path, 0640);
            $size = (int) filesize($path);
            Database::update('backups', ['status' => 'ok', 'size_bytes' => $size, 'sha256' => hash_file('sha256', $path),
                'tables_count' => $tables, 'rows_count' => $rows, 'finished_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $id]);
            return ['id' => $id, 'filename' => $filename, 'size' => $size, 'tables' => $tables, 'rows' => $rows];
        } catch (\Throwable $e) {
            if (isset($gz) && is_resource($gz)) {
                gzclose($gz);
            }
            @unlink($path);
            Database::update('backups', ['status' => 'failed', 'error' => substr($e->getMessage(), 0, 2000), 'finished_at' => date('Y-m-d H:i:s')],
                'id = :id', ['id' => $id]);
            Logger::error('Backup failed: ' . $e->getMessage());
            throw $e;
        }
    }

    /** Keep the newest $keep scheduled backups; manual and pre-update backups are kept until deleted. */
    public static function prune(int $keep): int
    {
        $keep = max(1, $keep);
        $old = Database::fetchAll("SELECT id, filename FROM backups WHERE trigger_type = 'scheduled' AND status = 'ok' ORDER BY id DESC LIMIT 1000 OFFSET $keep");
        foreach ($old as $b) {
            self::delete((int) $b['id']);
        }
        return count($old);
    }

    public static function delete(int $id): bool
    {
        $b = Database::fetch('SELECT filename FROM backups WHERE id = ?', [$id]);
        if ($b === null) {
            return false;
        }
        $path = self::path((string) $b['filename']);
        if ($path !== null && is_file($path)) {
            @unlink($path);
        }
        Database::query('DELETE FROM backups WHERE id = ?', [$id]);
        return true;
    }

    /** Absolute path for a recorded backup file name, or null if the name is not a safe backup name. */
    public static function path(string $filename): ?string
    {
        if (!preg_match('/^db-\d{8}-\d{6}-(manual|scheduled|pre_update)-[a-f0-9]{8}\.sql\.gz$/', $filename)) {
            return null;
        }
        return self::dir() . '/' . $filename;
    }

    public static function diskFree(): ?int
    {
        $f = @disk_free_space(self::dir());
        return $f === false ? null : (int) $f;
    }
}
