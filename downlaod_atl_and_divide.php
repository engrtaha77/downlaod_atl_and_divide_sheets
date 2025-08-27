<?php
/**
 * Auto download Active Taxpayer List (ATL) Excel file dynamically
 * and optionally split sheets into separate files (memory optimized).
 */
ini_set('memory_limit', '-1');
ini_set('max_execution_time', 600);

require 'vendor/autoload.php'; // PhpSpreadsheet
use PhpOffice\PhpSpreadsheet\IOFactory;

// ---------------- SETTINGS ----------------
$atl_page_url = "https://fbr.gov.pk/categ/active-taxpayer-list-income-tax/51147/30859/71169";
$download_dir = __DIR__ . "/downloads/";
$user_agent   = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36";

// ---------------- STEP 1: Load ATL Page ----------------
$ch = curl_init($atl_page_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_USERAGENT, $user_agent);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$html = curl_exec($ch);
curl_close($ch);

if (!$html) {
    die("❌ Failed to load ATL page.\n");
}

// ---------------- STEP 2: Extract Download Link ----------------
if (preg_match('/https:\/\/fbr\.gov\.pk\/Downloads\/\?id=(\d+)&amp;Type=Docs/', $html, $match)) {
    $download_url = str_replace("&amp;", "&", $match[0]);
    echo "🔗 Latest ATL link found: $download_url\n";
} else {
    die("❌ Could not find ATL download link on FBR page.\n");
}

// ---------------- STEP 3: Prepare Download Directory ----------------
if (!file_exists($download_dir)) {
    mkdir($download_dir, 0777, true);
    echo "📂 Created downloads folder: $download_dir\n";
}

// ---------------- STEP 4: Generate Filename ----------------
$filename  = "ATL_" . date("Y-m-d_H-i-s") . ".xlsx";
$file_path = $download_dir . $filename;

// ---------------- STEP 5: Download File with Progress ----------------
$fp = fopen($file_path, "w");
$ch = curl_init($download_url);
curl_setopt($ch, CURLOPT_FILE, $fp);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_USERAGENT, $user_agent);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_NOPROGRESS, false);
curl_setopt($ch, CURLOPT_PROGRESSFUNCTION, function ($resource, $download_size, $downloaded) {
    if ($download_size > 0) {
        $percent = ($downloaded / $download_size) * 100;
        echo "\r⬇️ Downloading: " . number_format($percent, 2) . "%";
    }
});

echo "⬇️ Starting download...\n";
if (curl_exec($ch)) {
    echo "\n✅ File downloaded successfully: $filename\n";
    echo "📂 Saved at: " . realpath($file_path) . "\n";
    echo "📏 Size: " . filesize($file_path) . " bytes\n";
} else {
    echo "\n❌ Download failed: " . curl_error($ch) . "\n";
    exit;
}
curl_close($ch);
fclose($fp);

// ---------------- STEP 6: Ask to Split Sheets ----------------
echo "\n❓ Do you want to split the downloaded ATL file into separate sheet files? (yes/no): ";
$handle = fopen("php://stdin", "r");
$input = trim(fgets($handle));
fclose($handle);

if (strtolower($input) === "yes") {
    $outputDir = $download_dir . "sheets_" . date("Y-m-d_H-i-s") . "/";
    if (!file_exists($outputDir)) {
        mkdir($outputDir, 0777, true);
    }

    echo "📂 Splitting sheets into: $outputDir\n";

    // ✅ Load only sheet names first (very lightweight)
    $reader = IOFactory::createReader("Xlsx");
    $reader->setReadDataOnly(true);
    $sheetNames = $reader->listWorksheetNames($file_path);

    echo "📑 Found " . count($sheetNames) . " sheets\n";

    // ✅ Process each sheet separately (avoids memory issues)
    foreach ($sheetNames as $sheetName) {
        echo "➡️ Processing sheet: $sheetName ...\n";

        // Load only this sheet
        $reader->setLoadSheetsOnly([$sheetName]);
        $spreadsheet = $reader->load($file_path);

        // Save this single sheet
        $safeSheetName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $sheetName);
        $outputFile = $outputDir . "ATL_" . $safeSheetName . ".xlsx";

        $writer = IOFactory::createWriter($spreadsheet, "Xlsx");
        $writer->save($outputFile);

        echo "✅ Saved: $outputFile\n";

        // Free memory
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
    }

    echo "🎉 All sheets split successfully!\n";
} else {
    echo "ℹ️ Skipping sheet splitting.\n";
}
