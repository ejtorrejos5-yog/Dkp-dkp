<?php
require_once __DIR__ . '/config/zip_helper.php';

$rootDir = realpath(__DIR__);
$archivePrefix = 'tournament/';
$skipNames = ['.git', '.github', '.vscode', 'node_modules', '.DS_Store', 'Thumbs.db'];

$entries = [];
$it = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($rootDir, FilesystemIterator::SKIP_DOTS)
);

foreach ($it as $file) {
    if (!$file->isFile()) continue;
    $fullPath = $file->getPathname();
    $relPath = str_replace('\\', '/', substr($fullPath, strlen($rootDir) + 1));

    $parts = explode('/', $relPath);
    $skip = false;
    foreach ($parts as $part) {
        if (in_array($part, $skipNames, true)) {
            $skip = true;
            break;
        }
    }
    if ($skip) continue;

    $raw = file_get_contents($fullPath);
    if ($raw === false) continue;

    $entries[] = [
        'name' => $archivePrefix . $relPath,
        'content' => $raw,
        'mtime' => $file->getMTime()
    ];
}

outputZipArchive('dinking-problems-tournament.zip', $entries);
