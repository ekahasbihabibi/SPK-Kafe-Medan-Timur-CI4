<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCafeRecommendationTables extends Migration
{
    public function up()
    {
        $this->createAdminTable();
        $this->createNodesTable();
        $this->createEdgesTable();
        $this->createCafesTable();
        $this->createCafeReviewsTable();
    }

    public function down()
    {
        $this->forge->dropTable('cafe_reviews', true);
        $this->forge->dropTable('cafes', true);
        $this->forge->dropTable('edges', true);
        $this->forge->dropTable('nodes', true);
        $this->forge->dropTable('admin', true);
    }

    private function createAdminTable(): void
    {
        if ($this->db->tableExists('admin')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'username' => [
                'type' => 'VARCHAR',
                'constraint' => 80,
            ],
            'password' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('username');
        $this->forge->createTable('admin');
    }

    private function createNodesTable(): void
    {
        if ($this->db->tableExists('nodes')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type' => 'BIGINT',
                'unsigned' => true,
            ],
            'latitude' => [
                'type' => 'DECIMAL',
                'constraint' => '10,7',
            ],
            'longitude' => [
                'type' => 'DECIMAL',
                'constraint' => '11,7',
            ],
            'coordinate_key' => [
                'type' => 'VARCHAR',
                'constraint' => 32,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('coordinate_key');
        $this->forge->addKey(['latitude', 'longitude']);
        $this->forge->createTable('nodes');
    }

    private function createEdgesTable(): void
    {
        if ($this->db->tableExists('edges')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type' => 'BIGINT',
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'from_node_id' => [
                'type' => 'BIGINT',
                'unsigned' => true,
            ],
            'to_node_id' => [
                'type' => 'BIGINT',
                'unsigned' => true,
            ],
            'distance_m' => [
                'type' => 'DECIMAL',
                'constraint' => '12,3',
            ],
            'is_bidirectional' => [
                'type' => 'TINYINT',
                'constraint' => 1,
                'default' => 1,
            ],
            'road_name' => [
                'type' => 'VARCHAR',
                'constraint' => 190,
                'null' => true,
            ],
            'road_class' => [
                'type' => 'VARCHAR',
                'constraint' => 80,
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('from_node_id');
        $this->forge->addKey('to_node_id');
        $this->forge->addForeignKey(
            'from_node_id',
            'nodes',
            'id',
            'CASCADE',
            'CASCADE'
        );
        $this->forge->addForeignKey(
            'to_node_id',
            'nodes',
            'id',
            'CASCADE',
            'CASCADE'
        );
        $this->forge->createTable('edges');
    }

    private function createCafesTable(): void
    {
        if ($this->db->tableExists('cafes')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type' => 'BIGINT',
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'code' => [
                'type' => 'VARCHAR',
                'constraint' => 10,
            ],
            'name' => [
                'type' => 'VARCHAR',
                'constraint' => 160,
            ],
            'category' => [
                'type' => 'VARCHAR',
                'constraint' => 80,
                'default' => 'Cafe',
            ],
            'address' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'rating' => [
                'type' => 'DECIMAL',
                'constraint' => '2,1',
                'null' => true,
            ],
            'review_count' => [
                'type' => 'INT',
                'unsigned' => true,
                'null' => true,
            ],
            'review_summary' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'review_source' => [
                'type' => 'VARCHAR',
                'constraint' => 80,
                'null' => true,
            ],
            'latitude' => [
                'type' => 'DECIMAL',
                'constraint' => '10,7',
            ],
            'longitude' => [
                'type' => 'DECIMAL',
                'constraint' => '11,7',
            ],
            'nearest_node_id' => [
                'type' => 'BIGINT',
                'unsigned' => true,
                'null' => true,
            ],
            'snap_distance_m' => [
                'type' => 'DECIMAL',
                'constraint' => '10,3',
                'null' => true,
            ],
            'is_published' => [
                'type' => 'TINYINT',
                'constraint' => 1,
                'default' => 1,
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
        $this->forge->addUniqueKey('code');
        $this->forge->addKey(['category', 'is_published']);
        $this->forge->addKey('rating');
        $this->forge->addForeignKey(
            'nearest_node_id',
            'nodes',
            'id',
            'SET NULL',
            'CASCADE'
        );
        $this->forge->createTable('cafes');
    }

    private function createCafeReviewsTable(): void
    {
        if ($this->db->tableExists('cafe_reviews')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type' => 'BIGINT',
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'cafe_id' => [
                'type' => 'BIGINT',
                'unsigned' => true,
            ],
            'reviewer_alias' => [
                'type' => 'VARCHAR',
                'constraint' => 80,
                'default' => 'Pengguna Gojek',
            ],
            'rating' => [
                'type' => 'DECIMAL',
                'constraint' => '2,1',
                'null' => true,
            ],
            'comment' => [
                'type' => 'TEXT',
            ],
            'observed_at' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'source' => [
                'type' => 'VARCHAR',
                'constraint' => 80,
                'default' => 'Gojek/GoFood',
            ],
            'is_visible' => [
                'type' => 'TINYINT',
                'constraint' => 1,
                'default' => 1,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['cafe_id', 'is_visible']);
        $this->forge->addForeignKey(
            'cafe_id',
            'cafes',
            'id',
            'CASCADE',
            'CASCADE'
        );
        $this->forge->createTable('cafe_reviews');
    }
}
