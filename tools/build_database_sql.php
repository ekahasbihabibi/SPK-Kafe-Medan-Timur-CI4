<?php

declare(strict_types=1);

const ROOT = __DIR__ . '/..';

$graphPath = ROOT . '/public/gis/medan_timur_roads.geojson';
$cafePath = ROOT . '/database/data/kafe_awal.json';
$outputPath = ROOT . '/database/sql/gis_kafe_medan_timur.sql';

$graph = json_decode((string) file_get_contents($graphPath), true, 512, JSON_THROW_ON_ERROR);
$cafes = json_decode((string) file_get_contents($cafePath), true, 512, JSON_THROW_ON_ERROR);
$features = $graph['features'] ?? [];

if (count($cafes) !== 6 || count($features) !== 6393) {
    throw new RuntimeException('Dataset tidak sesuai dengan snapshot penelitian.');
}

$nodeIds = [];
$nodes = [];
$edges = [];

foreach ($features as $feature) {
    $coordinates = $feature['geometry']['coordinates'] ?? [];
    $properties = $feature['properties'] ?? [];

    for ($index = 0; $index < count($coordinates) - 1; $index++) {
        $from = $coordinates[$index];
        $to = $coordinates[$index + 1];
        $fromId = nodeId($from, $nodeIds, $nodes);
        $toId = nodeId($to, $nodeIds, $nodes);

        if ($fromId === $toId) {
            continue;
        }

        $distance = count($coordinates) === 2
            && is_numeric($properties['length_m'] ?? null)
            ? (float) $properties['length_m']
            : haversine(
                (float) $from[1],
                (float) $from[0],
                (float) $to[1],
                (float) $to[0]
            );

        $edges[] = [
            'from_node_id' => $fromId,
            'to_node_id' => $toId,
            'distance_m' => round($distance, 3),
            'is_bidirectional' => ($properties['bidirectional'] ?? true) ? 1 : 0,
            'road_name' => $properties['name'] ?? null,
            'road_class' => $properties['highway'] ?? null,
        ];
    }
}

if (count($nodes) !== 5797 || count($edges) !== 6393) {
    throw new RuntimeException(
        sprintf(
            'Hasil graf tidak sesuai: %d node, %d edge.',
            count($nodes),
            count($edges)
        )
    );
}

$sql = <<<'SQL'
-- SPK Pemilihan Kafe Medan Timur - CodeIgniter 4
-- Database siap impor melalui phpMyAdmin.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `cafe_reviews`;
DROP TABLE IF EXISTS `cafes`;
DROP TABLE IF EXISTS `edges`;
DROP TABLE IF EXISTS `nodes`;
DROP TABLE IF EXISTS `admin`;

CREATE TABLE `admin` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(80) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `admin_username_unique` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `nodes` (
  `id` BIGINT UNSIGNED NOT NULL,
  `latitude` DECIMAL(10,7) NOT NULL,
  `longitude` DECIMAL(11,7) NOT NULL,
  `coordinate_key` VARCHAR(32) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nodes_coordinate_key_unique` (`coordinate_key`),
  KEY `nodes_lat_lng_index` (`latitude`, `longitude`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `edges` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `from_node_id` BIGINT UNSIGNED NOT NULL,
  `to_node_id` BIGINT UNSIGNED NOT NULL,
  `distance_m` DECIMAL(12,3) NOT NULL,
  `is_bidirectional` TINYINT(1) NOT NULL DEFAULT 1,
  `road_name` VARCHAR(190) NULL,
  `road_class` VARCHAR(80) NULL,
  PRIMARY KEY (`id`),
  KEY `edges_from_index` (`from_node_id`),
  KEY `edges_to_index` (`to_node_id`),
  CONSTRAINT `edges_from_foreign`
    FOREIGN KEY (`from_node_id`) REFERENCES `nodes` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `edges_to_foreign`
    FOREIGN KEY (`to_node_id`) REFERENCES `nodes` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cafes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(10) NOT NULL,
  `name` VARCHAR(160) NOT NULL,
  `category` VARCHAR(80) NOT NULL DEFAULT 'Cafe',
  `address` TEXT NULL,
  `rating` DECIMAL(2,1) NULL,
  `review_count` INT UNSIGNED NULL,
  `review_summary` TEXT NULL,
  `review_source` VARCHAR(80) NULL,
  `latitude` DECIMAL(10,7) NOT NULL,
  `longitude` DECIMAL(11,7) NOT NULL,
  `nearest_node_id` BIGINT UNSIGNED NULL,
  `snap_distance_m` DECIMAL(10,3) NULL,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cafes_code_unique` (`code`),
  KEY `cafes_category_published_index` (`category`, `is_published`),
  KEY `cafes_rating_index` (`rating`),
  CONSTRAINT `cafes_nearest_node_foreign`
    FOREIGN KEY (`nearest_node_id`) REFERENCES `nodes` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cafe_reviews` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cafe_id` BIGINT UNSIGNED NOT NULL,
  `reviewer_alias` VARCHAR(80) NOT NULL DEFAULT 'Pengguna Gojek',
  `rating` DECIMAL(2,1) NULL,
  `comment` TEXT NOT NULL,
  `observed_at` DATE NULL,
  `source` VARCHAR(80) NOT NULL DEFAULT 'Gojek/GoFood',
  `is_visible` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `cafe_reviews_visible_index` (`cafe_id`, `is_visible`),
  CONSTRAINT `cafe_reviews_cafe_foreign`
    FOREIGN KEY (`cafe_id`) REFERENCES `cafes` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SQL;

$sql .= PHP_EOL . "INSERT INTO `admin` (`username`, `password`, `created_at`) VALUES\n";
$sql .= "('admin', " . quote(password_hash('admin12345', PASSWORD_DEFAULT))
    . ", '2026-07-30 00:00:00');\n\n";

$sql .= insertStatements(
    'nodes',
    ['id', 'latitude', 'longitude', 'coordinate_key'],
    array_map(
        static fn (array $node): array => [
            $node['id'],
            fixed($node['latitude'], 7),
            fixed($node['longitude'], 7),
            quote($node['coordinate_key']),
        ],
        $nodes
    ),
    500
);

$sql .= insertStatements(
    'edges',
    [
        'from_node_id',
        'to_node_id',
        'distance_m',
        'is_bidirectional',
        'road_name',
        'road_class',
    ],
    array_map(
        static fn (array $edge): array => [
            $edge['from_node_id'],
            $edge['to_node_id'],
            fixed($edge['distance_m'], 3),
            $edge['is_bidirectional'],
            quote($edge['road_name']),
            quote($edge['road_class']),
        ],
        $edges
    ),
    500
);

$cafeRows = [];

foreach ($cafes as $index => $cafe) {
    $nearest = nearestNode(
        (float) $cafe['latitude'],
        (float) $cafe['longitude'],
        $nodes
    );
    $cafeRows[] = [
        $index + 1,
        quote($cafe['code']),
        quote($cafe['name']),
        quote($cafe['category']),
        quote($cafe['address']),
        fixed((float) $cafe['rating'], 1),
        (int) $cafe['review_count'],
        quote($cafe['review_summary']),
        quote($cafe['review_source']),
        fixed((float) $cafe['latitude'], 7),
        fixed((float) $cafe['longitude'], 7),
        $nearest['id'],
        fixed($nearest['distance_m'], 3),
        $cafe['is_published'] ? 1 : 0,
        "'2026-07-30 00:00:00'",
        "'2026-07-30 00:00:00'",
    ];
}

$sql .= insertStatements(
    'cafes',
    [
        'id',
        'code',
        'name',
        'category',
        'address',
        'rating',
        'review_count',
        'review_summary',
        'review_source',
        'latitude',
        'longitude',
        'nearest_node_id',
        'snap_distance_m',
        'is_published',
        'created_at',
        'updated_at',
    ],
    $cafeRows,
    100
);

$sql .= "\nSET FOREIGN_KEY_CHECKS = 1;\n";
file_put_contents($outputPath, $sql);

printf(
    "SQL dibuat: %s (%d node, %d edge, %d kafe)\n",
    $outputPath,
    count($nodes),
    count($edges),
    count($cafes)
);

function nodeId(array $coordinate, array &$nodeIds, array &$nodes): int
{
    $longitude = (float) $coordinate[0];
    $latitude = (float) $coordinate[1];
    $key = sprintf('%.7f,%.7f', $latitude, $longitude);

    if (isset($nodeIds[$key])) {
        return $nodeIds[$key];
    }

    $id = count($nodes) + 1;
    $nodeIds[$key] = $id;
    $nodes[] = [
        'id' => $id,
        'latitude' => $latitude,
        'longitude' => $longitude,
        'coordinate_key' => $key,
    ];

    return $id;
}

function nearestNode(float $latitude, float $longitude, array $nodes): array
{
    $bestId = null;
    $minimum = INF;

    foreach ($nodes as $node) {
        $distance = haversine(
            $latitude,
            $longitude,
            (float) $node['latitude'],
            (float) $node['longitude']
        );

        if ($distance < $minimum) {
            $minimum = $distance;
            $bestId = $node['id'];
        }
    }

    return ['id' => $bestId, 'distance_m' => $minimum];
}

function haversine(
    float $latitude1,
    float $longitude1,
    float $latitude2,
    float $longitude2
): float {
    $earthRadius = 6371000.0;
    $latDelta = deg2rad($latitude2 - $latitude1);
    $lngDelta = deg2rad($longitude2 - $longitude1);
    $a = sin($latDelta / 2) ** 2
        + cos(deg2rad($latitude1))
        * cos(deg2rad($latitude2))
        * sin($lngDelta / 2) ** 2;

    return 2 * $earthRadius * asin(min(1.0, sqrt($a)));
}

function quote(?string $value): string
{
    if ($value === null) {
        return 'NULL';
    }

    return "'" . str_replace(
        ["\\", "'", "\r", "\n"],
        ["\\\\", "''", '', ' '],
        $value
    ) . "'";
}

function fixed(float $value, int $decimals): string
{
    return number_format($value, $decimals, '.', '');
}

function insertStatements(
    string $table,
    array $columns,
    array $rows,
    int $chunkSize
): string {
    $output = '';
    $columnSql = implode(
        ', ',
        array_map(static fn (string $column): string => "`{$column}`", $columns)
    );

    foreach (array_chunk($rows, $chunkSize) as $chunk) {
        $values = array_map(
            static fn (array $row): string => '(' . implode(', ', $row) . ')',
            $chunk
        );
        $output .= "INSERT INTO `{$table}` ({$columnSql}) VALUES\n";
        $output .= implode(",\n", $values) . ";\n\n";
    }

    return $output;
}
