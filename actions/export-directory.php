<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$category = str_clean($_GET['category'] ?? '', 30);
$q = str_clean($_GET['q'] ?? '', 100);
$data = directory_data();
if ($category && !isset($data['categories'][$category])) {
    $category = '';
}
$items = directory_businesses(['category' => $category, 'q' => $q]);

$filename = 'foodlink-kothamangalam-directory-' . date('Ymd') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('X-Content-Type-Options: nosniff');

$out = fopen('php://output', 'w');
fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM for Excel
fputcsv($out, ['Business Name', 'Address', 'Category', 'Locality', 'Town', 'District', 'State']);

foreach ($items as $item) {
    fputcsv($out, [
        $item['name'],
        $item['address'],
        $data['categories'][$item['category']]['label'] ?? $item['category'],
        $item['locality'],
        $data['meta']['service_area'],
        $data['meta']['district'],
        $data['meta']['state'],
    ]);
}
fclose($out);
exit;
