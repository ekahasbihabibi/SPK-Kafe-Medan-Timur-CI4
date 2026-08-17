'use strict';

const fs = require('fs');
const path = require('path');

const root = path.resolve(__dirname, '..');
const graph = JSON.parse(
    fs.readFileSync(path.join(root, 'public/gis/medan_timur_roads.geojson'), 'utf8')
);
const cafes = JSON.parse(
    fs.readFileSync(path.join(root, 'database/data/kafe_awal.json'), 'utf8')
);
const outputPath = path.join(root, 'database/sql/gis_kafe_medan_timur.sql');
const nodeIds = new Map();
const nodes = [];
const edges = [];

for (const feature of graph.features || []) {
    const coordinates = feature.geometry?.coordinates || [];
    const properties = feature.properties || {};

    for (let index = 0; index < coordinates.length - 1; index += 1) {
        const from = coordinates[index];
        const to = coordinates[index + 1];
        const fromId = nodeId(from);
        const toId = nodeId(to);
        if (fromId === toId) continue;

        const distance = coordinates.length === 2 && Number.isFinite(Number(properties.length_m))
            ? Number(properties.length_m)
            : haversine(from[1], from[0], to[1], to[0]);

        edges.push({
            from_node_id: fromId,
            to_node_id: toId,
            distance_m: distance,
            is_bidirectional: properties.bidirectional === false ? 0 : 1,
            road_name: properties.name ?? null,
            road_class: properties.highway ?? null
        });
    }
}

if ((graph.features || []).length !== 6393 || nodes.length !== 5797 || edges.length !== 6393) {
    throw new Error(
        `Snapshot graf tidak sesuai: ${graph.features?.length || 0} feature, ${nodes.length} node, ${edges.length} edge.`
    );
}

if (cafes.length !== 6) {
    throw new Error('Dataset awal harus memuat enam kafe.');
}

let sql = `-- SPK Pemilihan Kafe Medan Timur - CodeIgniter 4
-- Database siap impor melalui phpMyAdmin.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS \`cafe_reviews\`;
DROP TABLE IF EXISTS \`cafes\`;
DROP TABLE IF EXISTS \`edges\`;
DROP TABLE IF EXISTS \`nodes\`;
DROP TABLE IF EXISTS \`admin\`;

CREATE TABLE \`admin\` (
  \`id\` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  \`username\` VARCHAR(80) NOT NULL,
  \`password\` VARCHAR(255) NOT NULL,
  \`created_at\` DATETIME NULL,
  PRIMARY KEY (\`id\`),
  UNIQUE KEY \`admin_username_unique\` (\`username\`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE \`nodes\` (
  \`id\` BIGINT UNSIGNED NOT NULL,
  \`latitude\` DECIMAL(10,7) NOT NULL,
  \`longitude\` DECIMAL(11,7) NOT NULL,
  \`coordinate_key\` VARCHAR(32) NOT NULL,
  PRIMARY KEY (\`id\`),
  UNIQUE KEY \`nodes_coordinate_key_unique\` (\`coordinate_key\`),
  KEY \`nodes_lat_lng_index\` (\`latitude\`, \`longitude\`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE \`edges\` (
  \`id\` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  \`from_node_id\` BIGINT UNSIGNED NOT NULL,
  \`to_node_id\` BIGINT UNSIGNED NOT NULL,
  \`distance_m\` DECIMAL(12,3) NOT NULL,
  \`is_bidirectional\` TINYINT(1) NOT NULL DEFAULT 1,
  \`road_name\` VARCHAR(190) NULL,
  \`road_class\` VARCHAR(80) NULL,
  PRIMARY KEY (\`id\`),
  KEY \`edges_from_index\` (\`from_node_id\`),
  KEY \`edges_to_index\` (\`to_node_id\`),
  CONSTRAINT \`edges_from_foreign\`
    FOREIGN KEY (\`from_node_id\`) REFERENCES \`nodes\` (\`id\`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT \`edges_to_foreign\`
    FOREIGN KEY (\`to_node_id\`) REFERENCES \`nodes\` (\`id\`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE \`cafes\` (
  \`id\` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  \`code\` VARCHAR(10) NOT NULL,
  \`name\` VARCHAR(160) NOT NULL,
  \`category\` VARCHAR(80) NOT NULL DEFAULT 'Cafe',
  \`address\` TEXT NULL,
  \`rating\` DECIMAL(2,1) NULL,
  \`review_count\` INT UNSIGNED NULL,
  \`review_summary\` TEXT NULL,
  \`review_source\` VARCHAR(80) NULL,
  \`latitude\` DECIMAL(10,7) NOT NULL,
  \`longitude\` DECIMAL(11,7) NOT NULL,
  \`nearest_node_id\` BIGINT UNSIGNED NULL,
  \`snap_distance_m\` DECIMAL(10,3) NULL,
  \`is_published\` TINYINT(1) NOT NULL DEFAULT 1,
  \`created_at\` DATETIME NULL,
  \`updated_at\` DATETIME NULL,
  PRIMARY KEY (\`id\`),
  UNIQUE KEY \`cafes_code_unique\` (\`code\`),
  KEY \`cafes_category_published_index\` (\`category\`, \`is_published\`),
  KEY \`cafes_rating_index\` (\`rating\`),
  CONSTRAINT \`cafes_nearest_node_foreign\`
    FOREIGN KEY (\`nearest_node_id\`) REFERENCES \`nodes\` (\`id\`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE \`cafe_reviews\` (
  \`id\` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  \`cafe_id\` BIGINT UNSIGNED NOT NULL,
  \`reviewer_alias\` VARCHAR(80) NOT NULL DEFAULT 'Pengguna Gojek',
  \`rating\` DECIMAL(2,1) NULL,
  \`comment\` TEXT NOT NULL,
  \`observed_at\` DATE NULL,
  \`source\` VARCHAR(80) NOT NULL DEFAULT 'Gojek/GoFood',
  \`is_visible\` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (\`id\`),
  KEY \`cafe_reviews_visible_index\` (\`cafe_id\`, \`is_visible\`),
  CONSTRAINT \`cafe_reviews_cafe_foreign\`
    FOREIGN KEY (\`cafe_id\`) REFERENCES \`cafes\` (\`id\`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO \`admin\` (\`username\`, \`password\`, \`created_at\`) VALUES
('admin', '$2y$10$gX2AAYO5IhNsGkDCmK3kpe8tcaPOubQBow314BC2Cqx.W0gGSlPTa', '2026-07-30 00:00:00');

`;

sql += insertStatements(
    'nodes',
    ['id', 'latitude', 'longitude', 'coordinate_key'],
    nodes.map((item) => [
        item.id,
        fixed(item.latitude, 7),
        fixed(item.longitude, 7),
        quote(item.coordinate_key)
    ])
);

sql += insertStatements(
    'edges',
    ['from_node_id', 'to_node_id', 'distance_m', 'is_bidirectional', 'road_name', 'road_class'],
    edges.map((item) => [
        item.from_node_id,
        item.to_node_id,
        fixed(item.distance_m, 3),
        item.is_bidirectional,
        quote(item.road_name),
        quote(item.road_class)
    ])
);

sql += insertStatements(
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
        'updated_at'
    ],
    cafes.map((cafe, index) => {
        const nearest = nearestNode(Number(cafe.latitude), Number(cafe.longitude));
        return [
            index + 1,
            quote(cafe.code),
            quote(cafe.name),
            quote(cafe.category),
            quote(cafe.address),
            fixed(cafe.rating, 1),
            Number(cafe.review_count),
            quote(cafe.review_summary),
            quote(cafe.review_source),
            fixed(cafe.latitude, 7),
            fixed(cafe.longitude, 7),
            nearest.id,
            fixed(nearest.distance_m, 3),
            cafe.is_published ? 1 : 0,
            "'2026-07-30 00:00:00'",
            "'2026-07-30 00:00:00'"
        ];
    }),
    100
);

sql += '\nSET FOREIGN_KEY_CHECKS = 1;\n';
fs.writeFileSync(outputPath, sql);
console.log(`SQL dibuat: ${outputPath} (${nodes.length} node, ${edges.length} edge, ${cafes.length} kafe)`);

function nodeId(coordinate) {
    const longitude = Number(coordinate[0]);
    const latitude = Number(coordinate[1]);
    const key = `${fixed(latitude, 7)},${fixed(longitude, 7)}`;

    if (nodeIds.has(key)) return nodeIds.get(key);

    const id = nodes.length + 1;
    nodeIds.set(key, id);
    nodes.push({ id, latitude, longitude, coordinate_key: key });
    return id;
}

function nearestNode(latitude, longitude) {
    let result = null;
    let minimum = Number.POSITIVE_INFINITY;

    for (const item of nodes) {
        const distance = haversine(latitude, longitude, item.latitude, item.longitude);
        if (distance < minimum) {
            minimum = distance;
            result = item;
        }
    }

    return { ...result, distance_m: minimum };
}

function haversine(latitude1, longitude1, latitude2, longitude2) {
    const radius = 6371000;
    const toRadians = Math.PI / 180;
    const latitudeDelta = (latitude2 - latitude1) * toRadians;
    const longitudeDelta = (longitude2 - longitude1) * toRadians;
    const value = Math.sin(latitudeDelta / 2) ** 2
        + Math.cos(latitude1 * toRadians)
        * Math.cos(latitude2 * toRadians)
        * Math.sin(longitudeDelta / 2) ** 2;
    return 2 * radius * Math.asin(Math.min(1, Math.sqrt(value)));
}

function fixed(value, decimals) {
    return Number(value).toFixed(decimals);
}

function quote(value) {
    if (value === null || value === undefined) return 'NULL';
    return `'${String(value)
        .replaceAll('\\', '\\\\')
        .replaceAll("'", "''")
        .replaceAll(/\r?\n/g, ' ')}'`;
}

function insertStatements(table, columns, rows, chunkSize = 500) {
    let result = '';
    const columnSql = columns.map((column) => `\`${column}\``).join(', ');

    for (let index = 0; index < rows.length; index += chunkSize) {
        const chunk = rows.slice(index, index + chunkSize);
        result += `INSERT INTO \`${table}\` (${columnSql}) VALUES\n`;
        result += chunk.map((row) => `(${row.join(', ')})`).join(',\n');
        result += ';\n\n';
    }

    return result;
}
