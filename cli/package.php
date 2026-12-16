<?php
/**
 * Builds the upload-ready release ZIP:  php cli/package.php
 * Output: dist/gst-calculator-pro-<version>.zip and a .sha256 file next to it.
 *
 * The ZIP is safe to extract OVER an existing installation: it never contains your settings
 * (config/config.php), the install lock, sessions, logs, backups, uploads or any other runtime
 * data, so extracting it cannot overwrite them. Files sit at the ZIP root (no extra top folder).
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
if (!class_exists(ZipArchive::class)) {
    fwrite(STDERR, "The PHP zip extension is required.\n");
    exit(1);
}

$root = dirname(__DIR__);
$version = trim((string) file_get_contents($root . '/VERSION'));
$dist = $root . '/dist';
$zipPath = "$dist/gst-calculator-pro-$version.zip";

/** Paths (relative, forward slashes) that must never be shipped. */
function excluded(string $rel): bool
{
    // Whole folders.
    foreach (['.git/', 'dist/', 'vendor/', 'node_modules/', '.idea/', '.vscode/', '.claude/'] as $dir) {
        if (str_starts_with($rel, $dir)) {
            return true;
        }
    }
    // Runtime data: inside storage/ only the folder skeleton (.htaccess / .gitignore) is shipped.
    if (str_starts_with($rel, 'storage/')) {
        if (str_ends_with($rel, '/')) {
            return false; // keep the empty folder skeleton
        }
        return !in_array(basename($rel), ['.htaccess', '.gitignore'], true);
    }
    // Settings and secrets.
    if (in_array($rel, ['config/config.php', 'config/config.php.tmp', '.env'], true)) {
        return true;
    }
    return (bool) preg_match('/(\.log|\.sql\.gz|\.bak|\.swp|~)$|(^|\/)\.DS_Store$|(^|\/)Thumbs\.db$/i', $rel);
}

if (!is_dir($dist) && !mkdir($dist, 0755, true)) {
    fwrite(STDERR, "Cannot create dist/\n");
    exit(1);
}
@unlink($zipPath);
$zip = new ZipArchive();
if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, "Cannot create $zipPath\n");
    exit(1);
}

$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
$files = 0;
$bytes = 0;
foreach ($it as $file) {
    $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
    if ($file->isDir()) {
        if (!excluded($rel . '/')) {
            $zip->addEmptyDir($rel);
        }
        continue;
    }
    if (excluded($rel)) {
        continue;
    }
    $zip->addFile($file->getPathname(), $rel);
    $files++;
    $bytes += $file->getSize();
}
$zip->close();

// Self-check: re-open the ZIP and make sure nothing sensitive slipped in.
$check = new ZipArchive();
$check->open($zipPath);
$bad = [];
for ($i = 0; $i < $check->numFiles; $i++) {
    $name = (string) $check->getNameIndex($i);
    if (preg_match('#^config/config\.php|^storage/(installed\.lock|cron\.lock|sessions/sess_|backups/db-|logs/.+\.log)|\.sql\.gz$#', $name)) {
        $bad[] = $name;
    }
}
$check->close();
if ($bad) {
    @unlink($zipPath);
    fwrite(STDERR, "ABORTED: sensitive files found in the package:\n - " . implode("\n - ", $bad) . "\n");
    exit(1);
}

$hash = hash_file('sha256', $zipPath);
file_put_contents($zipPath . '.sha256', $hash . '  ' . basename($zipPath) . "\n");
printf("Wrote %s\n%d files, %.1f MB uncompressed, %.1f MB zipped\nSHA-256 %s\n", $zipPath, $files, $bytes / 1048576, filesize($zipPath) / 1048576, $hash);
