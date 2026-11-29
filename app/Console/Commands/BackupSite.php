<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use ZipArchive;

/**
 * Maakt één zip met de database en alle geüploade foto's.
 * Draait dagelijks via de scheduler (routes/console.php).
 * Zet de map storage/app/backups daarnaast ook op een externe plek (zie docs/DEPLOY.md).
 */
#[Signature('site:backup {--keep=30 : Aantal dagen dat back-ups bewaard blijven}')]
#[Description('Back-up van database + uploads naar storage/app/backups')]
class BackupSite extends Command
{
    public function handle(): int
    {
        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir);
        $stamp = now()->format('Y-m-d_His');
        $dbCopy = "{$dir}/database_{$stamp}.sqlite";

        if (DB::connection()->getDriverName() === 'sqlite') {
            // VACUUM INTO maakt een consistente kopie, ook terwijl de site draait
            DB::statement('VACUUM INTO ?', [$dbCopy]);
        } else {
            $this->warn('Geen SQLite: maak de database-back-up via de hosting (mysqldump). Alleen uploads worden meegenomen.');
            $dbCopy = null;
        }

        $zipPath = "{$dir}/hafenstube_{$stamp}.zip";
        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
            throw new RuntimeException("Kan {$zipPath} niet aanmaken");
        }
        if ($dbCopy) {
            $zip->addFile($dbCopy, 'database.sqlite');
        }
        $uploads = public_path('uploads');
        if (is_dir($uploads)) {
            foreach (File::allFiles($uploads) as $file) {
                $zip->addFile($file->getPathname(), 'uploads/'.str_replace('\\', '/', $file->getRelativePathname()));
            }
        }
        $zip->close();
        if ($dbCopy) {
            File::delete($dbCopy);
        }

        // Oude back-ups opruimen
        $cutoff = now()->subDays((int) $this->option('keep'))->getTimestamp();
        foreach (File::files($dir) as $file) {
            if ($file->getExtension() === 'zip' && $file->getMTime() < $cutoff) {
                File::delete($file->getPathname());
            }
        }

        $this->info('Back-up gemaakt: '.basename($zipPath).' ('.round(filesize($zipPath) / 1024).' KB)');

        return self::SUCCESS;
    }
}
