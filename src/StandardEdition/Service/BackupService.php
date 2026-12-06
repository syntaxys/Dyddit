<?php

namespace Syntaxys\Dyddit\StandardEdition\Service;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class BackupService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        #[Autowire('%kernel.project_dir%/var/data.db')]
        private readonly string $databasePath,
    ) {
    }

    /**
     * Creates a consistent SQLite backup wrapped in a ZIP archive inside the system temp folder.
     *
     * @return array{zipPath: string, downloadName: string}
     */
    public function createDatabaseZipBackup(string $appPrefix = 'Dyddit'): array
    {
        if (!is_file($this->databasePath)) {
            throw new \RuntimeException('SQLite database file not found.');
        }

        if (!class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('PHP zip extension (ext-zip) is not installed.');
        }

        $timestamp = (new \DateTimeImmutable())->format('YmdHis');
        $downloadName = sprintf('%s_Backup_%s.zip', $appPrefix, $timestamp);

        $tmpDir = sys_get_temp_dir();
        $tmpDbFile = $tmpDir . '/dyddit_db_' . $timestamp . '_' . bin2hex(random_bytes(4)) . '.db';
        $tmpZipFile = $tmpDir . '/dyddit_zip_' . $timestamp . '_' . bin2hex(random_bytes(4)) . '.zip';

        // Use SQLite VACUUM INTO to create a transaction-safe snapshot of the live database
        $connection = $this->entityManager->getConnection();
        $escapedPath = str_replace("'", "''", $tmpDbFile);
        $connection->executeStatement(sprintf("VACUUM INTO '%s'", $escapedPath));

        $zip = new \ZipArchive();
        if ($zip->open($tmpZipFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpDbFile);
            throw new \RuntimeException('Could not create temporary ZIP archive.');
        }

        $zip->addFile($tmpDbFile, 'data.db');
        $zip->addFromString('RESTORE.txt', $this->getRestoreInstructions($downloadName));
        $zip->close();

        @unlink($tmpDbFile);

        return [
            'zipPath' => $tmpZipFile,
            'downloadName' => $downloadName,
        ];
    }

    public function getDatabaseSizeBytes(): int
    {
        return is_file($this->databasePath) ? (int) filesize($this->databasePath) : 0;
    }

    private function getRestoreInstructions(string $archiveName): string
    {
        return <<<TEXT
Dyddit Standard Edition (SE) - Database Backup
Archive: {$archiveName}
Created: {$this->nowIso()}

WORST-CASE RESTORE INSTRUCTIONS:
1. Extract 'data.db' from this ZIP archive.
2. Stop incoming writes or put your web server into maintenance mode.
3. Replace 'var/data.db' in your Dyddit installation directory with the extracted 'data.db'.
4. Ensure file ownership & write permissions match your web server user (e.g. www-data:www-data on both 'var/' and 'var/data.db').
5. Clear the Symfony cache if needed: php bin/console cache:clear
TEXT;
    }

    private function nowIso(): string
    {
        return (new \DateTimeImmutable())->format('c');
    }
}
