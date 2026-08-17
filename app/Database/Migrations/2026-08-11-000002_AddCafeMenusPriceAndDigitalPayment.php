<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class AddCafeMenusPriceAndDigitalPayment extends Migration
{
    public function up()
    {
        $this->addCafeRecommendationFields();
        $this->createCafeMenusTable();
        $this->importScrapedMenus();
        $this->applyRepresentativePrices();
    }

    public function down()
    {
        $this->forge->dropTable('cafe_menus', true);

        foreach ([
            'digital_payment_source',
            'digital_payment',
            'price_source_url',
            'price_menu',
            'price_basis',
            'representative_price',
        ] as $field) {
            if ($this->db->fieldExists($field, 'cafes')) {
                $this->forge->dropColumn('cafes', $field);
            }
        }
    }

    private function addCafeRecommendationFields(): void
    {
        if (!$this->db->tableExists('cafes')) {
            return;
        }

        $fields = [];

        if (!$this->db->fieldExists('representative_price', 'cafes')) {
            $fields['representative_price'] = [
                'type' => 'INT',
                'unsigned' => true,
                'null' => true,
                'after' => 'rating',
            ];
        }
        if (!$this->db->fieldExists('price_basis', 'cafes')) {
            $fields['price_basis'] = [
                'type' => 'VARCHAR',
                'constraint' => 80,
                'null' => true,
                'after' => 'representative_price',
            ];
        }
        if (!$this->db->fieldExists('price_menu', 'cafes')) {
            $fields['price_menu'] = [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => true,
                'after' => 'price_basis',
            ];
        }
        if (!$this->db->fieldExists('price_source_url', 'cafes')) {
            $fields['price_source_url'] = [
                'type' => 'TEXT',
                'null' => true,
                'after' => 'price_menu',
            ];
        }
        if (!$this->db->fieldExists('digital_payment', 'cafes')) {
            $fields['digital_payment'] = [
                'type' => 'TINYINT',
                'constraint' => 1,
                'null' => true,
                'default' => null,
                'after' => 'price_source_url',
            ];
        }
        if (!$this->db->fieldExists('digital_payment_source', 'cafes')) {
            $fields['digital_payment_source'] = [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => true,
                'after' => 'digital_payment',
            ];
        }

        if ($fields !== []) {
            $this->forge->addColumn('cafes', $fields);
        }
    }

    private function createCafeMenusTable(): void
    {
        if ($this->db->tableExists('cafe_menus')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type' => 'BIGINT',
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'cafe_code' => [
                'type' => 'VARCHAR',
                'constraint' => 10,
            ],
            'cafe_name' => [
                'type' => 'VARCHAR',
                'constraint' => 190,
            ],
            'category' => [
                'type' => 'VARCHAR',
                'constraint' => 160,
                'null' => true,
            ],
            'menu_name' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
            ],
            'description' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'price' => [
                'type' => 'INT',
                'unsigned' => true,
            ],
            'source_url' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'source_status' => [
                'type' => 'VARCHAR',
                'constraint' => 40,
                'default' => 'OK',
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('cafe_code');
        $this->forge->addKey('category');
        $this->forge->addKey('price');
        $this->forge->createTable('cafe_menus');
    }

    private function importScrapedMenus(): void
    {
        if (!$this->db->tableExists('cafe_menus')) {
            return;
        }

        if ($this->db->table('cafe_menus')->countAllResults() > 0) {
            return;
        }

        $path = ROOTPATH . 'database/data/menu_gofood.csv';
        if (!is_file($path)) {
            return;
        }

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException('File data menu GoFood tidak dapat dibuka.');
        }

        // Lewati header CSV.
        fgetcsv($handle);
        $batch = [];
        $now = date('Y-m-d H:i:s');

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 8 || trim((string) $row[3]) === '') {
                continue;
            }

            $batch[] = [
                'cafe_code' => $this->normalizeCafeCode((string) $row[0]),
                'cafe_name' => trim((string) $row[1]),
                'category' => trim((string) $row[2]) ?: null,
                'menu_name' => trim((string) $row[3]),
                'description' => trim((string) $row[4]) ?: null,
                'price' => max(0, (int) $row[5]),
                'source_url' => trim((string) $row[6]) ?: null,
                'source_status' => trim((string) $row[7]) ?: 'OK',
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($batch) >= 200) {
                $this->db->table('cafe_menus')->insertBatch($batch);
                $batch = [];
            }
        }

        fclose($handle);

        if ($batch !== []) {
            $this->db->table('cafe_menus')->insertBatch($batch);
        }
    }

    private function applyRepresentativePrices(): void
    {
        if (!$this->db->tableExists('cafes')) {
            return;
        }

        $path = ROOTPATH . 'database/data/harga_representatif.json';
        if (!is_file($path)) {
            return;
        }

        $items = json_decode((string) file_get_contents($path), true);
        if (!is_array($items)) {
            return;
        }

        foreach ($items as $item) {
            $rawCode = (string) ($item['kode_kafe'] ?? '');
            if (!preg_match('/^K0*(\d+)$/i', $rawCode, $matches)) {
                continue;
            }

            $number = (int) $matches[1];
            $codeVariants = ['K' . $number, 'K' . str_pad((string) $number, 2, '0', STR_PAD_LEFT)];

            $this->db->table('cafes')
                ->whereIn('code', array_values(array_unique($codeVariants)))
                ->update([
                    'representative_price' => (int) ($item['harga_representatif'] ?? 0),
                    'price_basis' => trim((string) ($item['dasar_harga'] ?? '')) ?: null,
                    'price_menu' => trim((string) ($item['menu_dasar'] ?? '')) ?: null,
                    'price_source_url' => trim((string) ($item['url_gofood'] ?? '')) ?: null,
                ]);
        }
    }

    private function normalizeCafeCode(string $code): string
    {
        if (preg_match('/^K0*(\d+)$/i', trim($code), $matches)) {
            return 'K' . (int) $matches[1];
        }

        return strtoupper(trim($code));
    }
}
