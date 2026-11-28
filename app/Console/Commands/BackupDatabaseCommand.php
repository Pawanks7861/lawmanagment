<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'backup:database
        {--path= : Destination directory (default storage/app/backups/database)}
        {--encrypt : Encrypt dump with APP_KEY-derived passphrase via openssl}
        {--keep=14 : Retention count of newest backups to keep}';

    protected $description = 'Create a MySQL dump for disaster recovery (never store under public/)';

    public function handle(): int
    {
        $connection = config('database.default');
        if ($connection !== 'mysql') {
            $this->error('backup:database currently supports mysql only (got '.$connection.').');

            return self::FAILURE;
        }

        $dir = $this->option('path') ?: storage_path('app/backups/database');
        File::ensureDirectoryExists($dir, 0750);

        if (Str::contains(realpath($dir) ?: $dir, ['public', 'Public'])) {
            $this->error('Refusing to write backups into a public web path.');

            return self::FAILURE;
        }

        $cfg = config('database.connections.mysql');
        $stamp = now()->format('Ymd_His');
        $rawFile = $dir.DIRECTORY_SEPARATOR."advocate_suite_{$stamp}.sql";

        $mysqldump = $this->resolveMysqldump();
        if ($mysqldump === null) {
            $this->error('mysqldump binary not found on PATH.');
            Log::error('backup.database.failed', ['reason' => 'mysqldump_missing']);

            return self::FAILURE;
        }

        $process = new Process([
            $mysqldump,
            '--host='.$cfg['host'],
            '--port='.(string) $cfg['port'],
            '--user='.$cfg['username'],
            '--single-transaction',
            '--routines',
            '--triggers',
            '--result-file='.$rawFile,
            $cfg['database'],
        ], null, [
            'MYSQL_PWD' => (string) $cfg['password'],
        ]);
        $process->setTimeout(600);
        $process->run();

        if (! $process->isSuccessful() || ! File::exists($rawFile)) {
            $this->error('mysqldump failed: '.$process->getErrorOutput());
            Log::error('backup.database.failed', ['stderr' => $process->getErrorOutput()]);

            return self::FAILURE;
        }

        $finalPath = $rawFile;
        if ($this->option('encrypt')) {
            $openssl = $this->resolveOpenssl();
            if ($openssl === null) {
                $this->error('openssl binary not found on PATH (required for --encrypt).');
                Log::error('backup.database.encrypt_failed', ['reason' => 'openssl_missing']);

                return self::FAILURE;
            }

            $encPath = $rawFile.'.enc';
            $pass = hash('sha256', (string) config('app.key'));
            $enc = new Process([
                $openssl, 'enc', '-aes-256-cbc', '-pbkdf2', '-salt',
                '-in', $rawFile,
                '-out', $encPath,
                '-pass', 'pass:'.$pass,
            ]);
            $enc->run();
            if (! $enc->isSuccessful()) {
                $this->error('openssl encrypt failed: '.$enc->getErrorOutput());
                Log::error('backup.database.encrypt_failed', ['stderr' => $enc->getErrorOutput()]);

                return self::FAILURE;
            }
            File::delete($rawFile);
            $finalPath = $encPath;
        }

        $this->prune($dir, (int) $this->option('keep'));
        $this->info('Backup written: '.$finalPath);
        Log::info('backup.database.ok', [
            'path' => basename($finalPath),
            'bytes' => File::size($finalPath),
            'encrypted' => (bool) $this->option('encrypt'),
        ]);

        return self::SUCCESS;
    }

    private function resolveMysqldump(): ?string
    {
        return $this->resolveBinary('mysqldump', [
            'C:\\wamp64\\bin\\mysql\\mysql8.0.31\\bin\\mysqldump.exe',
            'C:\\wamp64\\bin\\mysql\\mysql8.3.0\\bin\\mysqldump.exe',
            'C:\\wamp64\\bin\\mysql\\mysql9.1.0\\bin\\mysqldump.exe',
        ]);
    }

    private function resolveOpenssl(): ?string
    {
        return $this->resolveBinary('openssl', [
            'C:\\Program Files\\Git\\usr\\bin\\openssl.exe',
            'C:\\Program Files\\OpenSSL-Win64\\bin\\openssl.exe',
            'C:\\wamp64\\bin\\apache\\apache2.4.59\\bin\\openssl.exe',
        ]);
    }

    /**
     * @param  list<string>  $fallbacks
     */
    private function resolveBinary(string $name, array $fallbacks): ?string
    {
        $which = new Process(['where', $name]);
        $which->run();
        if ($which->isSuccessful()) {
            $line = trim(explode("\n", str_replace("\r", '', $which->getOutput()))[0] ?? '');
            if ($line !== '' && is_file($line)) {
                return $line;
            }
        }

        foreach ($fallbacks as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function prune(string $dir, int $keep): void
    {
        $files = collect(File::files($dir))
            ->filter(fn ($f) => preg_match('/advocate_suite_.*\.(sql|sql\.enc)$/', $f->getFilename()))
            ->sortByDesc(fn ($f) => $f->getMTime())
            ->values();

        foreach ($files->slice(max(0, $keep)) as $old) {
            File::delete($old->getPathname());
        }
    }
}
