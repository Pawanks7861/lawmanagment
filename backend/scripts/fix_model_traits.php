<?php

$dir = dirname(__DIR__) . '/app/Models';

foreach (glob($dir.'/*.php') as $file) {
    $contents = file_get_contents($file);
    $fixed = preg_replace('/(use HasFactory)\r?\n(\s+use )/', "$1;\n$2", $contents);
    $fixed = preg_replace('/(use SoftDeletes)\r?\n(\s+use BelongsToChamber)/', "$1;\n$2", $fixed);
    if ($fixed !== $contents) {
        file_put_contents($file, $fixed);
    }
}

echo "Trait semicolons fixed.\n";