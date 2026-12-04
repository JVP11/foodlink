<?php

function directory_file_data(): array
{
    static $data = null;
    if ($data === null) {
        $data = require __DIR__ . '/../data/kothamangalam-businesses.php';
    }
    return $data;
}

function directory_uses_database(): bool
{
    if (!db_available()) {
        return false;
    }
    try {
        $n = (int) db()->query('SELECT COUNT(*) FROM directory_businesses WHERE is_active = 1')->fetchColumn();
        return $n > 0;
    } catch (Throwable $e) {
        return false;
    }
}

function directory_data(): array
{
    $file = directory_file_data();

    if (!directory_uses_database()) {
        return $file;
    }

    $localities = [];
    try {
        foreach (db()->query('SELECT name, latitude, longitude FROM directory_localities')->fetchAll() as $row) {
            $localities[$row['name']] = [(float) $row['latitude'], (float) $row['longitude']];
        }
    } catch (Throwable $e) {
        $localities = $file['localities'];
    }
    if (!$localities) {
        $localities = $file['localities'];
    }

    $businesses = [];
    $stmt = db()->query(
        'SELECT name, address, category, locality FROM directory_businesses WHERE is_active = 1 ORDER BY name ASC'
    );
    foreach ($stmt->fetchAll() as $row) {
        $businesses[] = [
            'name' => $row['name'],
            'address' => $row['address'],
            'category' => $row['category'],
            'locality' => $row['locality'],
        ];
    }

    return [
        'meta' => $file['meta'],
        'localities' => $localities,
        'categories' => $file['categories'],
        'businesses' => $businesses,
        'source' => 'database',
    ];
}

function directory_businesses(array $filters = []): array
{
    // Prefer direct SQL when table is populated (faster + shows real DB ids).
    if (directory_uses_database()) {
        $where = ['is_active = 1'];
        $params = [];
        if (!empty($filters['category'])) {
            $where[] = 'category = ?';
            $params[] = $filters['category'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(name LIKE ? OR address LIKE ? OR locality LIKE ?)';
            $q = '%' . $filters['q'] . '%';
            $params[] = $q;
            $params[] = $q;
            $params[] = $q;
        }
        $sql = 'SELECT id, name, address, category, locality, latitude AS lat, longitude AS lng
                FROM directory_businesses WHERE ' . implode(' AND ', $where) . ' ORDER BY name ASC';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $items[] = [
                'id' => (int) $row['id'],
                'name' => $row['name'],
                'address' => $row['address'],
                'category' => $row['category'],
                'locality' => $row['locality'],
                'lat' => $row['lat'] !== null ? (float) $row['lat'] : null,
                'lng' => $row['lng'] !== null ? (float) $row['lng'] : null,
            ];
        }
        return $items;
    }

    $data = directory_data();
    $localities = $data['localities'];
    $items = [];

    foreach ($data['businesses'] as $i => $biz) {
        $locality = $biz['locality'] ?? 'Kothamangalam';
        $coords = $localities[$locality] ?? $localities['Kothamangalam'];
        $jitterLat = (($i % 7) - 3) * 0.0011;
        $jitterLng = (($i % 5) - 2) * 0.0013;

        $row = [
            'id' => $i + 1,
            'name' => $biz['name'],
            'address' => $biz['address'],
            'category' => $biz['category'],
            'locality' => $locality,
            'lat' => round($coords[0] + $jitterLat, 6),
            'lng' => round($coords[1] + $jitterLng, 6),
        ];

        if (!empty($filters['category']) && $filters['category'] !== $row['category']) {
            continue;
        }
        if (!empty($filters['q'])) {
            $hay = mb_strtolower($row['name'] . ' ' . $row['address'] . ' ' . $row['locality']);
            if (!str_contains($hay, mb_strtolower($filters['q']))) {
                continue;
            }
        }
        $items[] = $row;
    }

    usort($items, static fn($a, $b) => strcasecmp($a['name'], $b['name']));
    return $items;
}

function directory_counts(): array
{
    $counts = ['all' => 0, 'hotel' => 0, 'caterer' => 0, 'supermarket' => 0];

    if (directory_uses_database()) {
        $counts['all'] = (int) db()->query('SELECT COUNT(*) FROM directory_businesses WHERE is_active = 1')->fetchColumn();
        foreach (db()->query('SELECT category, COUNT(*) AS c FROM directory_businesses WHERE is_active = 1 GROUP BY category')->fetchAll() as $row) {
            $counts[$row['category']] = (int) $row['c'];
        }
        return $counts;
    }

    foreach (directory_data()['businesses'] as $biz) {
        $counts['all']++;
        $counts[$biz['category']] = ($counts[$biz['category']] ?? 0) + 1;
    }
    return $counts;
}
