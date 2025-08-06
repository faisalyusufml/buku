<?php

function getFinalUrl($url) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_exec($ch);
    $finalUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    curl_close($ch);
    return $finalUrl;
}

function scrapeProductInfo($url) {
    $html = @file_get_contents($url);
    if (!$html) return false;

    preg_match('/<meta property="og:title" content="([^"]+)"/i', $html, $titleMatch);
    preg_match('/<meta property="og:description" content="([^"]+)"/i', $html, $descMatch);
    preg_match('/<meta property="og:image" content="([^"]+)"/i', $html, $imgMatch);
    preg_match('/<meta property="og:url" content="([^"]+)"/i', $html, $urlMatch);

    $title = $titleMatch[1] ?? 'Judul tidak ditemukan';
    $desc = $descMatch[1] ?? 'Deskripsi tidak ditemukan';
    $image = $imgMatch[1] ?? 'https://via.placeholder.com/300?text=No+Image';
    $productUrl = $urlMatch[1] ?? $url;

    $encodedRedirect = urlencode(str_replace("https://www.gramedia.com", "", $productUrl));
    $buyUrl = "https://www.gramedia.com/login?redirectUrl={$encodedRedirect}%3Futm_source%3DAffiliate10533";

    return [
        'title' => $title,
        'description' => $desc,
        'image' => $image,
        'buy_url' => $buyUrl
    ];
}

// Lokasi file CSV
$csvFile = __DIR__ . '/Book.csv';

// Folder output Hugo
$outputDir = __DIR__ . '/content/produk/';
if (!file_exists($outputDir)) mkdir($outputDir, 0777, true);

// Buka file CSV
if (($handle = fopen($csvFile, "r")) !== false) {
    $row = 0;
    while (($data = fgetcsv($handle, 1000, ";")) !== false) {
        $row++;
        if ($row === 1) continue; // Skip header

        [$no, $produk, $kategori, $link] = $data;

        if (empty($link) || !filter_var($link, FILTER_VALIDATE_URL)) {
            echo "⛔ Lewati baris ke-$row (link tidak valid): $link\n";
            continue;
        }

        echo "🔗 Memproses: $link\n";
        $finalUrl = getFinalUrl($link);
        $info = scrapeProductInfo($finalUrl);

        if (!$info) {
            echo "❌ Gagal scrape: $finalUrl\n";
            continue;
        }

        $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $info['title']), '-'));
        $filePath = $outputDir . $slug . '.md';

        $md = <<<MD
---
title: "{$info['title']}"
image: "{$info['image']}"
description: "{$info['description']}"
affiliate_url: "{$info['buy_url']}"
type: "produk"
---

{$info['description']}
MD;

        file_put_contents($filePath, $md);
        echo "✅ Sukses buat: $filePath\n";

        usleep(500000); // Delay 0.5 detik
    }
    fclose($handle);
} else {
    echo "❌ Gagal membuka file CSV\n";
}
