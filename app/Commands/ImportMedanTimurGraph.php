<?php

namespace App\Commands;

use App\Libraries\DijkstraService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;
use RuntimeException;
use Throwable;

class ImportMedanTimurGraph extends BaseCommand
{
    protected $group = 'GIS';
    protected $name = 'graph:import';
    protected $description = 'Impor graf jalan Medan Timur dari GeoJSON.';
    protected $usage = 'graph:import [path]';
    protected $arguments = [
        'path' => 'Lokasi GeoJSON. Default: public/gis/medan_timur_roads.geojson',
    ];

    public function run(array $params)
    {
        $path = $params[0] ?? FCPATH . 'gis/medan_timur_roads.geojson';

        if (!is_file($path)) {
            CLI::error('GeoJSON tidak ditemukan: ' . $path);

            return;
        }

        try {
            [$nodes, $edges] = $this->parseGeoJson($path);
            $db = Database::connect();

            if (!$db->tableExists('nodes') || !$db->tableExists('edges')) {
                throw new RuntimeException(
                    'Tabel nodes/edges belum ada. Jalankan php spark migrate.'
                );
            }

            $db->transStart();
            $db->table('cafes')->set([
                'nearest_node_id' => null,
                'snap_distance_m' => null,
            ])->update();
            $db->query('SET FOREIGN_KEY_CHECKS = 0');
            $db->query('TRUNCATE TABLE `edges`');
            $db->query('TRUNCATE TABLE `nodes`');
            $db->query('SET FOREIGN_KEY_CHECKS = 1');

            foreach (array_chunk($nodes, 800) as $chunk) {
                $db->table('nodes')->insertBatch($chunk);
            }

            foreach (array_chunk($edges, 800) as $chunk) {
                $db->table('edges')->insertBatch($chunk);
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new RuntimeException('Transaksi impor graf gagal.');
            }

            $this->snapCafes($nodes);

            CLI::write(
                sprintf(
                    'Selesai: %s node dan %s edge berhasil diimpor.',
                    number_format(count($nodes), 0, ',', '.'),
                    number_format(count($edges), 0, ',', '.')
                ),
                'green'
            );
        } catch (Throwable $exception) {
            try {
                Database::connect()->query('SET FOREIGN_KEY_CHECKS = 1');
            } catch (Throwable) {
            }

            CLI::error($exception->getMessage());
        }
    }

    private function parseGeoJson(string $path): array
    {
        $geoJson = json_decode(
            (string) file_get_contents($path),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        $features = $geoJson['features'] ?? [];

        if ($features === []) {
            throw new RuntimeException('GeoJSON tidak memiliki feature jalan.');
        }

        $nodeIds = [];
        $nodes = [];
        $edges = [];

        foreach ($features as $feature) {
            $geometry = $feature['geometry'] ?? [];

            if (($geometry['type'] ?? '') !== 'LineString') {
                continue;
            }

            $coordinates = $geometry['coordinates'] ?? [];
            $properties = $feature['properties'] ?? [];

            for ($index = 0; $index < count($coordinates) - 1; $index++) {
                $from = $coordinates[$index];
                $to = $coordinates[$index + 1];

                if (!$this->validCoordinate($from) || !$this->validCoordinate($to)) {
                    continue;
                }

                $fromId = $this->nodeId($from, $nodeIds, $nodes);
                $toId = $this->nodeId($to, $nodeIds, $nodes);

                if ($fromId === $toId) {
                    continue;
                }

                $distance = count($coordinates) === 2
                    && is_numeric($properties['length_m'] ?? null)
                    ? (float) $properties['length_m']
                    : DijkstraService::haversine(
                        (float) $from[1],
                        (float) $from[0],
                        (float) $to[1],
                        (float) $to[0]
                    );

                $edges[] = [
                    'from_node_id' => $fromId,
                    'to_node_id' => $toId,
                    'distance_m' => round($distance, 3),
                    'is_bidirectional' => ($properties['bidirectional'] ?? true)
                        ? 1
                        : 0,
                    'road_name' => $properties['name'] ?? null,
                    'road_class' => $properties['highway'] ?? null,
                ];
            }
        }

        if ($nodes === [] || $edges === []) {
            throw new RuntimeException('Tidak ada node/edge valid untuk diimpor.');
        }

        return [$nodes, $edges];
    }

    private function nodeId(
        array $coordinate,
        array &$nodeIds,
        array &$nodes
    ): int {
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

    private function validCoordinate($coordinate): bool
    {
        return is_array($coordinate)
            && count($coordinate) >= 2
            && is_numeric($coordinate[0])
            && is_numeric($coordinate[1]);
    }

    private function snapCafes(array $nodes): void
    {
        $db = Database::connect();
        $cafes = $db->table('cafes')->get()->getResultArray();

        foreach ($cafes as $cafe) {
            $bestId = null;
            $minimum = INF;

            foreach ($nodes as $node) {
                $distance = DijkstraService::haversine(
                    (float) $cafe['latitude'],
                    (float) $cafe['longitude'],
                    (float) $node['latitude'],
                    (float) $node['longitude']
                );

                if ($distance < $minimum) {
                    $minimum = $distance;
                    $bestId = $node['id'];
                }
            }

            $db->table('cafes')
                ->where('id', $cafe['id'])
                ->update([
                    'nearest_node_id' => $bestId,
                    'snap_distance_m' => round($minimum, 3),
                ]);
        }
    }
}
