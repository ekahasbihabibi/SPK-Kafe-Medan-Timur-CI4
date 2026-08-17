<?php

namespace App\Database\Seeds;

use App\Libraries\DijkstraService;
use CodeIgniter\Database\Seeder;
use RuntimeException;
use Throwable;

class CafeSeeder extends Seeder
{
    public function run()
    {
        $path = ROOTPATH . 'database/data/kafe_awal.json';
        $cafes = json_decode((string) file_get_contents($path), true);

        if (!is_array($cafes) || count($cafes) !== 6) {
            throw new RuntimeException(
                'database/data/kafe_awal.json harus memuat enam kafe awal.'
            );
        }

        $adminBuilder = $this->db->table('admin');

        if (!$adminBuilder->where('username', 'admin')->get()->getRowArray()) {
            $adminBuilder->insert([
                'username' => 'admin',
                'password' => password_hash('admin12345', PASSWORD_DEFAULT),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        $cafeBuilder = $this->db->table('cafes');

        foreach ($cafes as $cafe) {
            $row = [
                'code' => $cafe['code'],
                'name' => $cafe['name'],
                'category' => $cafe['category'],
                'address' => $cafe['address'],
                'rating' => $cafe['rating'],
                'review_count' => $cafe['review_count'],
                'review_summary' => $cafe['review_summary'],
                'review_source' => $cafe['review_source'],
                'latitude' => $cafe['latitude'],
                'longitude' => $cafe['longitude'],
                'is_published' => $cafe['is_published'] ? 1 : 0,
                'updated_at' => date('Y-m-d H:i:s'),
            ];
            $existing = $cafeBuilder
                ->where('code', $cafe['code'])
                ->get()
                ->getRowArray();

            if ($existing) {
                $cafeBuilder->where('id', $existing['id'])->update($row);
            } else {
                $row['created_at'] = date('Y-m-d H:i:s');
                $cafeBuilder->insert($row);
            }
        }

        $this->snapCafesWhenGraphExists();
    }

    private function snapCafesWhenGraphExists(): void
    {
        if (
            !$this->db->tableExists('nodes')
            || $this->db->table('nodes')->countAllResults() === 0
        ) {
            return;
        }

        try {
            $service = new DijkstraService($this->db);
            $cafes = $this->db->table('cafes')->get()->getResultArray();

            foreach ($cafes as $cafe) {
                $node = $service->nearestNode(
                    (float) $cafe['latitude'],
                    (float) $cafe['longitude']
                );
                $this->db->table('cafes')
                    ->where('id', $cafe['id'])
                    ->update([
                        'nearest_node_id' => $node['id'],
                        'snap_distance_m' => round(
                            $node['snap_distance_m'],
                            3
                        ),
                    ]);
            }
        } catch (Throwable) {
            // Seeder tetap dapat digunakan sebelum graph diimpor.
        }
    }
}
