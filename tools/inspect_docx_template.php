<?php
declare(strict_types=1);

/**
 * Internal helper for DOCX inspection.
 * Extracts word/document.xml from DOCX templates and prints key text nodes.
 */

$root = dirname(__DIR__); // project root (c:/xampp/htdocs/New folder)
$docxFiles = [
    $root . DIRECTORY_SEPARATOR . 'template.docx',
    $root . DIRECTORY_SEPARATOR . 'Ram pay slip.docx',
];

@mkdir($root . DIRECTORY_SEPARATOR . 'tmp_docx_inspect', 0775, true);
$outDir = $root . DIRECTORY_SEPARATOR . 'tmp_docx_inspect';

foreach ($docxFiles as $docxPath) {
    if (!is_file($docxPath)) {
        echo 'Missing file: ' . $docxPath . PHP_EOL;
        continue;
    }

    $base = basename($docxPath, '.docx');
    $zip = new ZipArchive();
    if ($zip->open($docxPath) !== true) {
        echo 'Unable to open: ' . $docxPath . PHP_EOL;
        continue;
    }

    $xml = $zip->getFromName('word/document.xml');
    $zip->close();
    if (!is_string($xml) || $xml === '') {
        echo 'Unable to read document.xml for: ' . $docxPath . PHP_EOL;
        continue;
    }

    $txtPath = $outDir . DIRECTORY_SEPARATOR . $base . '_document.xml';
    file_put_contents($txtPath, $xml);

    // Very lightweight extraction: pull all w:t node strings.
    $doc = new DOMDocument();
    $doc->loadXML($xml);
    $xp = new DOMXPath($doc);
    $xp->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

    $nodes = $xp->query('//w:t');
    $texts = [];
    if ($nodes) {
        foreach ($nodes as $t) {
            /** @var DOMElement $t */
            $s = trim((string) $t->nodeValue);
            if ($s !== '') {
                $texts[$s] = true;
            }
        }
    }

    $keyWords = ['Pay Slip','Loss','LOP','PAN','A/C','A/C.','Date of Joining','Paid Days','Net Salary','Net Salary Payable','Forty Thousand','Month'];
    echo '---- ' . $base . ' (template inspection) ----' . PHP_EOL;
    foreach (array_keys($texts) as $s) {
        foreach ($keyWords as $kw) {
            if (stripos($s, $kw) !== false) {
                echo $s . PHP_EOL;
                break;
            }
        }
    }
    echo 'Saved extracted XML to: ' . $txtPath . PHP_EOL;
}

echo 'Done.' . PHP_EOL;

