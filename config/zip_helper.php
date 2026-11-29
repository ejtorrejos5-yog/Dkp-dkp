<?php
/**
 * Pure-PHP ZIP archive builder and HTTP downloader.
 * Each entry in $entries must have: ['name' => string, 'content' => string, 'mtime' => int].
 */
function outputZipArchive(string $downloadFilename, array $entries): void
{
    $zipDosTime = static function (int $timestamp): int {
        $d = getdate($timestamp);
        $year = max(1980, $d['year']) - 1980;
        return ($year << 25)
            | ($d['mon'] << 21)
            | ($d['mday'] << 16)
            | ($d['hours'] << 11)
            | ($d['minutes'] << 5)
            | ($d['seconds'] >> 1);
    };

    $useDeflate = function_exists('gzdeflate');
    $localData = '';
    $centralDir = '';
    $offset = 0;
    $count = 0;

    foreach ($entries as $entry) {
        $raw = $entry['content'];
        $name = $entry['name'];
        $nameLen = strlen($name);
        $uncompLen = strlen($raw);
        $crc = crc32($raw);
        $dosTime = $zipDosTime($entry['mtime'] ?? time());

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
    header('Content-Disposition: attachment; filename="' . $downloadFilename . '"');
    header('Content-Length: ' . strlen($zipBinary));
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo $zipBinary;
    exit;
}
