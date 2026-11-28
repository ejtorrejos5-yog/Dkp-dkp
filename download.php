<?php
/**
 * Pure-PHP ZIP exporter for the Dinking Problems Tournament System.
 * Works without ZipArchive or shell exec on both XAMPP and Docker/Render.
 */

$rootDir = realpath(__DIR__);
$archivePrefix = 'tournament/';
$skipNames = ['.git', '.github', '.vscode', 'node_modules', '.DS_Store', 'Thumbs.db'];

$files = [];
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

    $files[] = [
        'name' => $archivePrefix . $relPath,
        'path' => $fullPath,
        'mtime' => $file->getMTime()
    ];
}

function zipDosTime(int $timestamp): int {
    $d = getdate($timestamp);
    $year = max(1980, $d['year']) - 1980;
    return ($year << 25)
        | ($d['mon'] << 21)
        | ($d['mday'] << 16)
        | ($d['hours'] << 11)
        | ($d['minutes'] << 5)
        | ($d['seconds'] >> 1);
}

$useDeflate = function_exists('gzdeflate');
$localData = '';
$centralDir = '';
$offset = 0;
$count = 0;

foreach ($files as $f) {
    $raw = file_get_contents($f['path']);
    if ($raw === false) continue;

    $name = $f['name'];
    $nameLen = strlen($name);
    $uncompLen = strlen($raw);
    $crc = crc32($raw);
    $dosTime = zipDosTime($f['mtime']);

    if ($useDeflate && $uncompLen > 0) {
        $compressed = gzdeflate($raw, 6);
        $method = 8;
        $compLen = strlen($compressed);
    } else {
        $compressed = $raw;
        $method = 0;
        $compLen = $uncompLen;
    }

    $localHeader = pack(
        'VvvvvvVVVvv',
        0x04034b50,
        20,
        0,
        $method,
        $dosTime & 0xFFFF,
        ($dosTime >> 16) & 0xFFFF,
        $crc,
        $compLen,
        $uncompLen,
        $nameLen,
        0
    );

    $localEntry = $localHeader . $name . $compressed;
    $localData .= $localEntry;

    $centralHeader = pack(
        'VvvvvvvVVVvvvvvVV',
        0x02014b50,
        20,
        20,
        0,
        $method,
        $dosTime & 0xFFFF,
        ($dosTime >> 16) & 0xFFFF,
        $crc,
        $compLen,
        $uncompLen,
        $nameLen,
        0,
        0,
        0,
        0,
        32,
        $offset
    );

    $centralDir .= $centralHeader . $name;
    $offset += strlen($localEntry);
    $count++;
}

$endOfCentral = pack(
    'VvvvvVVv',
    0x06054b50,
    0,
    0,
    $count,
    $count,
    strlen($centralDir),
    strlen($localData),
    0
);

$zipBinary = $localData . $centralDir . $endOfCentral;

while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="dinking-problems-tournament.zip"');
header('Content-Length: ' . strlen($zipBinary));
header('Cache-Control: no-store, no-cache, must-revalidate');
echo $zipBinary;
exit;
