<?php
/**
 * Auto download Active Taxpayer List (ATL) Excel file dynamically
 * Scrapes latest `id` from FBR website <a href="..."> link.
 */

$atl_page_url = "https://fbr.gov.pk/categ/active-taxpayer-list-income-tax/51147/30859/71169"; // main ATL page
$download_dir = __DIR__ . "/downloads/";
$user_agent   = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36";

// Step 1: Load the ATL page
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

// Step 2: Extract the full download link with `id=XXXX`
if (preg_match('/https:\/\/fbr\.gov\.pk\/Downloads\/\?id=(\d+)&amp;Type=Docs/', $html, $match)) {
    // Build the final download link (fix HTML entity &amp;)
    $download_url = str_replace("&amp;", "&", $match[0]);
    echo "🔗 Latest ATL link found: $download_url\n";
} else {
    die("❌ Could not find ATL download link on FBR page.\n");
}

// Step 3: Prepare download directory
if (!file_exists($download_dir)) {
    mkdir($download_dir, 0777, true);
    echo "📂 Created downloads folder: $download_dir\n";
}

// Step 4: Generate filename with timestamp
$filename  = "ATL_" . date("Y-m-d_H-i-s") . ".xlsx";
$file_path = $download_dir . $filename;

// Step 5: Download with progress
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

// Step 6: Execute
echo "⬇️ Starting download...\n";
if (curl_exec($ch)) {
    echo "\n✅ File downloaded successfully: $filename\n";
    echo "📂 Saved at: " . realpath($file_path) . "\n";
    echo "📏 Size: " . filesize($file_path) . " bytes\n";
} else {
    echo "\n❌ Download failed: " . curl_error($ch) . "\n";
}
curl_close($ch);
fclose($fp);
