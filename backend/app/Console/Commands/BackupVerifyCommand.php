<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class BackupVerifyCommand extends Command
{
    protected $signature = 'backup:verify {file : Path to .sql or .sql.enc or .zip backup}';

    protected $description = 'Verify a backup artifact exists, is non-empty, and has expected magic/header';

    public function handle(): int
    {
        $file = $this->argument('file');
        if (! File::exists($file)) {
            $this->error('Backup file not found.');

            return self::FAILURE;
        }

        $size = File::size($file);
        if ($size < 32) {
            $this->error('Backup file is empty or too small.');

            return self::FAILURE;
        }

        $basename = basename($file);
        if (str_ends_with($basename, '.zip')) {
            $fh = fopen($file, 'rb');
            $magic = $fh ? fread($fh, 4) : '';
            if ($fh) {
                fclose($fh);
            }
            if ($magic !== "PK\x03\x04" && $magic !== "PK\x05\x06") {
                $this->error('Zip magic header missing.');

                return self::FAILURE;
            }
        } elseif (str_ends_with($basename, '.sql')) {
            $fh = fopen($file, 'rb');
            $sample = $fh ? (string) fread($fh, 200) : '';
            if ($fh) {
                fclose($fh);
            }
            if (! str_contains(strtolower($sample), 'mysql') && ! str_contains($sample, '--')) {
                $this->warn('SQL dump header did not match common mysqldump markers; file still present ('.$size.' bytes).');
            }
        } elseif (str_ends_with($basename, '.enc')) {
            $this->info('Encrypted dump present ('.$size.' bytes). Decrypt before restore testing.');
        } else {
            $this->error('Unsupported backup extension.');

            return self::FAILURE;
        }

        $this->info("Backup OK: {$basename} ({$size} bytes)");

        return self::SUCCESS;
    }
}
