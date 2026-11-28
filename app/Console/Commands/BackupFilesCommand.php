<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use ZipArchive;

class BackupFilesCommand extends Command
{
    protected $signature = 'backup:files
        {--path= : Destination directory (default storage/app/backups/files)}
        {--keep=14 : Retention count}';

    protected $description = 'Archive private legal document storage for recovery (not public web root)';

    public function handle(): int
    {
        $dir = $this->option('path') ?: storage_path('app/backups/files');
        File::ensureDirectoryExists($dir, 0750);

        if (Str::contains(realpath($dir) ?: $dir, ['public', 'Public'])) {
            $this->error('Refusing to write backups into a public web path.');

            return self::FAILURE;
        }

        if (! class_exists(ZipArchive::class)) {
            $this->error('PHP ZipArchive extension is required.');

            return self::FAILURE;
        }

        $source = storage_path('app/private');
        if (! File::isDirectory($source)) {
            File::ensureDirectoryExists($source, 0750);
        }

        $stamp = now()->format('Ymd_His');
        $zipPath = $dir.DIRECTORY_SEPARATOR."private_files_{$stamp}.zip";
        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $this->error('Unable to create zip archive.');

            return self::FAILURE;
        }

        $files = File::allFiles($source);
        foreach ($files as $file) {
            $relative = ltrim(str_replace('\\', '/', Str::after($file->getPathname(), $source)), '/');
            $zip->addFile($file->getPathname(), 'private/'.$relative);
        }
        $zip->close();

        $this->prune($dir, (int) $this->option('keep'));
        $this->info('File backup written: '.$zipPath.' ('.count($files).' files)');
        Log::info('backup.files.ok', [
            'path' => basename($zipPath),
            'file_count' => count($files),
            'bytes' => File::size($zipPath),
        ]);

        return self::SUCCESS;
    }

    private function prune(string $dir, int $keep): void
    {
        $files = collect(File::files($dir))
            ->filter(fn ($f) => str_starts_with($f->getFilename(), 'private_files_'))
            ->sortByDesc(fn ($f) => $f->getMTime())
            ->values();

        foreach ($files->slice(max(0, $keep)) as $old) {
            File::delete($old->getPathname());
        }
    }
}
