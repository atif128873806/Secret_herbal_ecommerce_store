<?php

namespace App\Console\Commands;

use FilesystemIterator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use PDO;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;
use ZipArchive;

class BackupStore extends Command
{
    private const KEEP = 14;

    private const DATABASE_PATTERN = '/^store-db-\d{8}-\d{6}\.sqlite$/D';

    private const UPLOADS_PATTERN = '/^store-uploads-\d{8}-\d{6}\.zip$/D';

    protected $signature = 'store:backup
        {--dir= : Backup directory (default: storage/backups)}
        {--database= : SQLite file to back up (default: the configured database)}';

    protected $description = 'Back up the SQLite database and uploaded images, keeping the newest 14 of each';

    public function handle(): int
    {
        $connection = (string) config('database.default');
        if (config("database.connections.{$connection}.driver") !== 'sqlite') {
            $this->error("store:backup only supports SQLite, but the \"{$connection}\" connection is not SQLite. Use your database server's backup tool.");

            return self::FAILURE;
        }

        $database = (string) ($this->option('database') ?: config("database.connections.{$connection}.database"));
        if (! is_file($database)) {
            $this->error("SQLite database file not found: {$database}");

            return self::FAILURE;
        }

        $directory = rtrim((string) ($this->option('dir') ?: storage_path('backups')), '/');
        // Files hold customer data: readable by the owner only, from the moment they exist.
        $previousMask = umask(0077);

        try {
            if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
                throw new RuntimeException("Could not create the backup directory: {$directory}");
            }

            $stamp = now()->format('Ymd-His');
            $this->write("{$directory}/store-db-{$stamp}.sqlite", fn (string $target) => $this->copyDatabase($database, $target));
            $this->write("{$directory}/store-uploads-{$stamp}.zip", fn (string $target) => $this->archiveUploads($target));
        } catch (Throwable $exception) {
            report($exception);
            $this->error('Backup failed: '.$exception->getMessage());

            return self::FAILURE;
        } finally {
            umask($previousMask);
        }

        $this->prune($directory, self::DATABASE_PATTERN);
        $this->prune($directory, self::UPLOADS_PATTERN);
        $this->info("Backup written to {$directory} ({$stamp}).");

        return self::SUCCESS;
    }

    /**
     * Build under a temporary name, so a failed run never leaves a file that looks complete.
     */
    private function write(string $path, callable $create): void
    {
        $partial = $path.'.partial';
        if (is_file($partial)) {
            unlink($partial);
        }

        try {
            $create($partial);
            if (! chmod($partial, 0600) || ! rename($partial, $path)) {
                throw new RuntimeException("Could not save {$path}");
            }
        } finally {
            if (is_file($partial)) {
                unlink($partial);
            }
        }
    }

    /**
     * VACUUM INTO gives a consistent snapshot even while the store is writing.
     */
    private function copyDatabase(string $source, string $target): void
    {
        $pdo = new PDO('sqlite:'.$source, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('PRAGMA busy_timeout = 10000');
        $pdo->exec('VACUUM INTO '.$pdo->quote($target));
    }

    private function archiveUploads(string $target): void
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('The PHP zip extension is required to archive uploads.');
        }

        $zip = new ZipArchive;
        if ($zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create the uploads archive.');
        }

        // Keeps the archive valid when nothing has been uploaded yet.
        $zip->addEmptyDir('uploads');

        $root = Storage::disk('public')->path('uploads');
        if (is_dir($root)) {
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if ($file->isFile() && ! $file->isLink()) {
                    $zip->addFile($file->getPathname(), 'uploads/'.substr($file->getPathname(), strlen($root) + 1));
                }
            }
        }

        if (! $zip->close()) {
            throw new RuntimeException('Could not write the uploads archive.');
        }
    }

    /**
     * Only files matching this command's own names are ever removed.
     */
    private function prune(string $directory, string $pattern): void
    {
        $own = array_values(array_filter(scandir($directory) ?: [], fn (string $name): bool => preg_match($pattern, $name) === 1));
        // Names carry the timestamp, so name order is age order.
        rsort($own);

        foreach (array_slice($own, self::KEEP) as $name) {
            unlink("{$directory}/{$name}");
        }
    }
}
