<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use RuntimeException;
use SplPriorityQueue;

final class DijkstraService
{
    private BaseConnection $db;

    /** @var array<int, array{id:int, latitude:float, longitude:float}> */
    private array $nodes = [];

    /** @var array<int, list<array{node_id:int, distance_m:float}>> */
    private array $adjacency = [];

    private bool $loaded = false;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    public function nearestNode(float $latitude, float $longitude): array
    {
        $this->loadGraph();
        $best = null;
        $minimum = INF;

        foreach ($this->nodes as $node) {
            $distance = self::haversine(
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

        if ($best === null) {
            throw new RuntimeException('Graf jalan belum memiliki node.');
        }

        $best['snap_distance_m'] = $minimum;

        return $best;
    }

    public function recommend(
        float $startLatitude,
        float $startLongitude,
        array $cafes
    ): array {
        if ($cafes === []) {
            throw new RuntimeException('Tidak ada kafe yang memenuhi kriteria.');
        }

        $this->loadGraph();
        $start = $this->nearestNode($startLatitude, $startLongitude);
        $candidates = [];
        $targetNodeIds = [];

        foreach ($cafes as $cafe) {
            $target = $this->nearestNode(
                (float) $cafe['latitude'],
                (float) $cafe['longitude']
            );
            $cafe['_target'] = $target;
            $candidates[] = $cafe;
            $targetNodeIds[] = $target['id'];
        }

        $search = $this->shortestPaths(
            (int) $start['id'],
            array_values(array_unique($targetNodeIds))
        );
        $alternatives = [];

        foreach ($candidates as $cafe) {
            $target = $cafe['_target'];
            $targetId = (int) $target['id'];

            if (!isset($search['distances'][$targetId])) {
                continue;
            }

            $path = $this->buildPath(
                $search['previous'],
                (int) $start['id'],
                $targetId
            );

            if ($path === []) {
                continue;
            }

            $graphDistance = (float) $search['distances'][$targetId];
            $totalDistance = (float) $start['snap_distance_m']
                + $graphDistance
                + (float) $target['snap_distance_m'];

            $alternatives[] = [
                'cafe' => $this->cafePayload($cafe),
                'target' => $target,
                'path' => $path,
                'graph_distance_m' => round($graphDistance, 3),
                'distance_m' => round($totalDistance, 3),
                'route_nodes' => count($path),
                'visited_nodes' => $search['settled_counts'][$targetId]
                    ?? count($search['visited']),
            ];
        }

        if ($alternatives === []) {
            throw new RuntimeException(
                'Kafe yang memenuhi filter tidak terhubung dengan lokasi awal pada graf jalan.'
            );
        }

        usort(
            $alternatives,
            static fn (array $left, array $right): int =>
                $left['distance_m'] <=> $right['distance_m']
        );

        $winner = $alternatives[0];
        $routeCoordinates = array_map(
            fn (int $nodeId): array => [
                $this->nodes[$nodeId]['longitude'],
                $this->nodes[$nodeId]['latitude'],
            ],
            $winner['path']
        );
        $target = $winner['target'];
        $cafe = $winner['cafe'];

        return [
            'cafe' => $cafe,
            'start' => [
                'latitude' => $startLatitude,
                'longitude' => $startLongitude,
                'node_id' => $start['id'],
                'node_latitude' => $start['latitude'],
                'node_longitude' => $start['longitude'],
                'snap_distance_m' => round($start['snap_distance_m'], 3),
            ],
            'target' => [
                'node_id' => $target['id'],
                'node_latitude' => $target['latitude'],
                'node_longitude' => $target['longitude'],
                'snap_distance_m' => round($target['snap_distance_m'], 3),
            ],
            'route' => [
                'type' => 'Feature',
                'properties' => [
                    'method' => 'Dijkstra',
                ],
                'geometry' => [
                    'type' => 'LineString',
                    'coordinates' => $routeCoordinates,
                ],
            ],
            'access_connectors' => [
                'type' => 'FeatureCollection',
                'features' => [
                    [
                        'type' => 'Feature',
                        'properties' => ['type' => 'start_snap'],
                        'geometry' => [
                            'type' => 'LineString',
                            'coordinates' => [
                                [$startLongitude, $startLatitude],
                                [$start['longitude'], $start['latitude']],
                            ],
                        ],
                    ],
                    [
                        'type' => 'Feature',
                        'properties' => ['type' => 'target_snap'],
                        'geometry' => [
                            'type' => 'LineString',
                            'coordinates' => [
                                [$target['longitude'], $target['latitude']],
                                [(float) $cafe['longitude'], (float) $cafe['latitude']],
                            ],
                        ],
                    ],
                ],
            ],
            'graph_distance_m' => $winner['graph_distance_m'],
            'distance_m' => $winner['distance_m'],
            'distance_km' => round($winner['distance_m'] / 1000, 3),
            'statistics' => [
                'route_nodes' => $winner['route_nodes'],
                'route_edges' => max(0, $winner['route_nodes'] - 1),
                'visited_nodes' => $winner['visited_nodes'],
                'total_nodes' => count($this->nodes),
            ],
            'estimates' => $this->travelEstimates($winner['distance_m']),
            'alternatives' => array_map(
                static fn (array $item): array => [
                    'id' => $item['cafe']['id'],
                    'code' => $item['cafe']['code'],
                    'name' => $item['cafe']['name'],
                    'rating' => $item['cafe']['rating'],
                    'representative_price' => $item['cafe']['representative_price'],
                    'digital_payment' => $item['cafe']['digital_payment'],
                    'price_basis' => $item['cafe']['price_basis'],
                    'price_menu' => $item['cafe']['price_menu'],
                    'cheapest_menu' => $item['cafe']['cheapest_menu'] ?? null,
                    'distance_m' => $item['distance_m'],
                    'graph_distance_m' => $item['graph_distance_m'],
                    'target_snap_distance_m' => round(
                        $item['target']['snap_distance_m'],
                        3
                    ),
                    'route_nodes' => $item['route_nodes'],
                    'visited_nodes' => $item['visited_nodes'],
                ],
                $alternatives
            ),
            'data_source' => 'OpenStreetMap GeoJSON, graf Medan Timur',
        ];
    }

    private function loadGraph(): void
    {
        if ($this->loaded) {
            return;
        }

        if (
            !$this->db->tableExists('nodes')
            || !$this->db->tableExists('edges')
        ) {
            throw new RuntimeException(
                'Tabel graf belum tersedia. Impor database SQL atau jalankan php spark graph:import.'
            );
        }

        $nodeRows = $this->db->table('nodes')
            ->select('id, latitude, longitude')
            ->get()
            ->getResultArray();

        foreach ($nodeRows as $row) {
            $id = (int) $row['id'];
            $this->nodes[$id] = [
                'id' => $id,
                'latitude' => (float) $row['latitude'],
                'longitude' => (float) $row['longitude'],
            ];
            $this->adjacency[$id] = [];
        }

        if ($this->nodes === []) {
            throw new RuntimeException(
                'Graf jalan masih kosong. Jalankan php spark graph:import.'
            );
        }

        $edgeRows = $this->db->table('edges')
            ->select('from_node_id, to_node_id, distance_m, is_bidirectional')
            ->get()
            ->getResultArray();

        foreach ($edgeRows as $row) {
            $from = (int) $row['from_node_id'];
            $to = (int) $row['to_node_id'];
            $distance = (float) $row['distance_m'];

            $this->adjacency[$from][] = [
                'node_id' => $to,
                'distance_m' => $distance,
            ];

            if ((bool) $row['is_bidirectional']) {
                $this->adjacency[$to][] = [
                    'node_id' => $from,
                    'distance_m' => $distance,
                ];
            }
        }

        $this->loaded = true;
    }

    private function shortestPaths(int $startNodeId, array $targetNodeIds): array
    {
        if (!isset($this->nodes[$startNodeId])) {
            throw new RuntimeException('Node awal tidak ditemukan.');
        }

        $distances = [$startNodeId => 0.0];
        $previous = [];
        $visited = [];
        $settledCounts = [];
        $remaining = array_fill_keys($targetNodeIds, true);
        $queue = new SplPriorityQueue();
        $queue->setExtractFlags(SplPriorityQueue::EXTR_BOTH);
        $queue->insert($startNodeId, 0.0);

        while (!$queue->isEmpty() && $remaining !== []) {
            $current = $queue->extract();
            $currentNodeId = (int) $current['data'];
            $currentDistance = -((float) $current['priority']);

            if (isset($visited[$currentNodeId])) {
                continue;
            }

            if (
                $currentDistance
                > (($distances[$currentNodeId] ?? INF) + 0.000001)
            ) {
                continue;
            }

            $visited[$currentNodeId] = true;

            if (isset($remaining[$currentNodeId])) {
                $settledCounts[$currentNodeId] = count($visited);
                unset($remaining[$currentNodeId]);
            }

            foreach ($this->adjacency[$currentNodeId] ?? [] as $neighbor) {
                $neighborId = $neighbor['node_id'];
                $candidateDistance = $currentDistance
                    + $neighbor['distance_m'];

                if ($candidateDistance < ($distances[$neighborId] ?? INF)) {
                    $distances[$neighborId] = $candidateDistance;
                    $previous[$neighborId] = $currentNodeId;
                    $queue->insert($neighborId, -$candidateDistance);
                }
            }
        }

        return [
            'distances' => $distances,
            'previous' => $previous,
            'visited' => $visited,
            'settled_counts' => $settledCounts,
        ];
    }

    private function buildPath(array $previous, int $start, int $end): array
    {
        if ($start === $end) {
            return [$start];
        }

        $path = [$end];
        $cursor = $end;

        while ($cursor !== $start) {
            if (!isset($previous[$cursor])) {
                return [];
            }

            $cursor = (int) $previous[$cursor];
            $path[] = $cursor;
        }

        return array_reverse($path);
    }

    private function cafePayload(array $cafe): array
    {
        unset($cafe['_target']);

        return [
            'id' => (int) $cafe['id'],
            'code' => $cafe['code'],
            'name' => $cafe['name'],
            'category' => $cafe['category'],
            'address' => $cafe['address'],
            'rating' => $cafe['rating'] === null
                ? null
                : (float) $cafe['rating'],
            'representative_price' => ($cafe['representative_price'] ?? null) === null
                ? null
                : (int) $cafe['representative_price'],
            'price_basis' => $cafe['price_basis'] ?? null,
            'price_menu' => $cafe['price_menu'] ?? null,
            'cheapest_menu' => $cafe['cheapest_menu'] ?? null,
            'digital_payment' => ($cafe['digital_payment'] ?? null) === null
                ? null
                : (int) $cafe['digital_payment'],
            'latitude' => (float) $cafe['latitude'],
            'longitude' => (float) $cafe['longitude'],
        ];
    }

    private function travelEstimates(float $distanceMeters): array
    {
        $distanceKm = $distanceMeters / 1000;

        return [
            'walking' => $this->duration(($distanceKm / 5) * 60),
            'motorcycle' => $this->duration(($distanceKm / 30) * 60),
            'car' => $this->duration(($distanceKm / 40) * 60),
        ];
    }

    private function duration(float $minutes): string
    {
        $minutes = max(1, (int) ceil($minutes));

        if ($minutes < 60) {
            return $minutes . ' menit';
        }

        $hours = intdiv($minutes, 60);
        $remaining = $minutes % 60;

        return $remaining === 0
            ? $hours . ' jam'
            : $hours . ' jam ' . $remaining . ' menit';
    }

    public static function haversine(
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
}
