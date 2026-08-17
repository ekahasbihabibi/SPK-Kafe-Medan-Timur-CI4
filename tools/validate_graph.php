<?php

declare(strict_types=1);

const ROOT = __DIR__ . '/..';

$graph = json_decode(
    (string) file_get_contents(ROOT . '/public/gis/medan_timur_roads.geojson'),
    true,
    512,
    JSON_THROW_ON_ERROR
);
$cafes = json_decode(
    (string) file_get_contents(ROOT . '/database/data/kafe_awal.json'),
    true,
    512,
    JSON_THROW_ON_ERROR
);
$nodesByKey = [];
$nodes = [];
$adjacency = [];

foreach ($graph['features'] ?? [] as $feature) {
    $coordinates = $feature['geometry']['coordinates'] ?? [];
    $properties = $feature['properties'] ?? [];

    for ($index = 0; $index < count($coordinates) - 1; $index++) {
        $from = node($coordinates[$index], $nodesByKey, $nodes, $adjacency);
        $to = node($coordinates[$index + 1], $nodesByKey, $nodes, $adjacency);
        $distance = count($coordinates) === 2
            ? (float) $properties['length_m']
            : haversine(
                $from['latitude'],
                $from['longitude'],
                $to['latitude'],
                $to['longitude']
            );
        $adjacency[$from['id']][] = [$to['id'], $distance];

        if ($properties['bidirectional'] ?? true) {
            $adjacency[$to['id']][] = [$from['id'], $distance];
        }
    }
}

assertSame(6393, count($graph['features'] ?? []), 'Jumlah feature');
assertSame(5797, count($nodes), 'Jumlah node');
assertSame(6, count($cafes), 'Jumlah kafe');

$start = nearest(3.614449, 98.675392, $nodes);
$distances = [$start['id'] => 0.0];
$previous = [];
$visited = [];
$queue = new SplPriorityQueue();
$queue->setExtractFlags(SplPriorityQueue::EXTR_BOTH);
$queue->insert($start['id'], 0.0);

while (!$queue->isEmpty()) {
    $item = $queue->extract();
    $nodeId = (int) $item['data'];
    $distance = -((float) $item['priority']);

    if (isset($visited[$nodeId])) {
        continue;
    }

    if ($distance > (($distances[$nodeId] ?? INF) + 0.000001)) {
        continue;
    }

    $visited[$nodeId] = true;

    foreach ($adjacency[$nodeId] ?? [] as [$neighborId, $weight]) {
        $candidate = $distance + $weight;

        if ($candidate < ($distances[$neighborId] ?? INF)) {
            $distances[$neighborId] = $candidate;
            $previous[$neighborId] = $nodeId;
            $queue->insert($neighborId, -$candidate);
        }
    }
}

$results = [];

foreach ($cafes as $cafe) {
    $target = nearest(
        (float) $cafe['latitude'],
        (float) $cafe['longitude'],
        $nodes
    );
    $graphDistance = $distances[$target['id']] ?? INF;
    $results[$cafe['code']] = round(
        $start['snap_distance_m']
        + $graphDistance
        + $target['snap_distance_m'],
        3
    );
}

assertNear(816.578, $results['K1'], 0.05, 'Jarak total K1');
assertNear(2558.236, $results['K5'], 0.05, 'Jarak total K5');

asort($results);
assertSame('K1', array_key_first($results), 'Rekomendasi tanpa filter');

$eligible = array_filter(
    $cafes,
    static fn (array $cafe): bool =>
        (float) $cafe['rating'] >= 4.8
        && (int) $cafe['review_count'] >= 51
);
assertSame(1, count($eligible), 'Kafe pada filter 4,8 dan 51 ulasan');
assertSame('K6', array_values($eligible)[0]['code'], 'Hasil filter K6');

echo "VALID\n";
printf("Feature jalan : %s\n", number_format(6393, 0, ',', '.'));
printf("Node graf     : %s\n", number_format(count($nodes), 0, ',', '.'));
printf("K1 total      : %.3f m\n", $results['K1']);
printf("K5 total      : %.3f m\n", $results['K5']);
echo "Rekomendasi   : K1 tanpa filter; K6 untuk rating 4,8 dan 51 ulasan\n";

function node(
    array $coordinate,
    array &$nodesByKey,
    array &$nodes,
    array &$adjacency
): array {
    $longitude = (float) $coordinate[0];
    $latitude = (float) $coordinate[1];
    $key = sprintf('%.7f,%.7f', $latitude, $longitude);

    if (isset($nodesByKey[$key])) {
        return $nodes[$nodesByKey[$key]];
    }

    $id = count($nodes) + 1;
    $nodesByKey[$key] = $id;
    $nodes[$id] = [
        'id' => $id,
        'latitude' => $latitude,
        'longitude' => $longitude,
    ];
    $adjacency[$id] = [];

    return $nodes[$id];
}

function nearest(float $latitude, float $longitude, array $nodes): array
{
    $best = null;
    $minimum = INF;

    foreach ($nodes as $node) {
        $distance = haversine(
            $latitude,
            $longitude,
            $node['latitude'],
            $node['longitude']
        );

        if ($distance < $minimum) {
            $minimum = $distance;
            $best = $node;
        }
    }

    $best['snap_distance_m'] = $minimum;

    return $best;
}

function haversine(
    float $latitude1,
    float $longitude1,
    float $latitude2,
    float $longitude2
): float {
    $radius = 6371000.0;
    $latitudeDelta = deg2rad($latitude2 - $latitude1);
    $longitudeDelta = deg2rad($longitude2 - $longitude1);
    $a = sin($latitudeDelta / 2) ** 2
        + cos(deg2rad($latitude1))
        * cos(deg2rad($latitude2))
        * sin($longitudeDelta / 2) ** 2;

    return 2 * $radius * asin(min(1.0, sqrt($a)));
}

function assertSame($expected, $actual, string $label): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(
            "{$label} tidak sesuai. Harapan: {$expected}; aktual: {$actual}"
        );
    }
}

function assertNear(
    float $expected,
    float $actual,
    float $tolerance,
    string $label
): void {
    if (abs($expected - $actual) > $tolerance) {
        throw new RuntimeException(
            sprintf(
                '%s tidak sesuai. Harapan %.3f; aktual %.3f.',
                $label,
                $expected,
                $actual
            )
        );
    }
}
