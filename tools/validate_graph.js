'use strict';

const fs = require('fs');
const path = require('path');

class MinHeap {
    constructor() {
        this.items = [];
    }

    get size() {
        return this.items.length;
    }

    push(item) {
        let index = this.items.push(item) - 1;
        while (index > 0) {
            const parent = Math.floor((index - 1) / 2);
            if (this.items[parent][0] <= item[0]) break;
            this.items[index] = this.items[parent];
            index = parent;
        }
        this.items[index] = item;
    }

    pop() {
        const first = this.items[0];
        const last = this.items.pop();
        if (this.items.length === 0) return first;

        let index = 0;
        while (true) {
            const left = (index * 2) + 1;
            const right = left + 1;
            if (left >= this.items.length) break;

            const child = right < this.items.length
                && this.items[right][0] < this.items[left][0]
                ? right
                : left;
            if (this.items[child][0] >= last[0]) break;
            this.items[index] = this.items[child];
            index = child;
        }
        this.items[index] = last;
        return first;
    }
}

const root = path.resolve(__dirname, '..');
const graph = JSON.parse(
    fs.readFileSync(path.join(root, 'public/gis/medan_timur_roads.geojson'), 'utf8')
);
const cafes = JSON.parse(
    fs.readFileSync(path.join(root, 'database/data/kafe_awal.json'), 'utf8')
);
const nodeKeys = new Map();
const nodes = new Map();
const adjacency = new Map();

for (const feature of graph.features || []) {
    const coordinates = feature.geometry?.coordinates || [];
    const properties = feature.properties || {};

    for (let index = 0; index < coordinates.length - 1; index += 1) {
        const from = getNode(coordinates[index]);
        const to = getNode(coordinates[index + 1]);
        const distance = coordinates.length === 2
            ? Number(properties.length_m)
            : haversine(from.latitude, from.longitude, to.latitude, to.longitude);

        adjacency.get(from.id).push([to.id, distance]);
        if (properties.bidirectional !== false) {
            adjacency.get(to.id).push([from.id, distance]);
        }
    }
}

assert(graph.features.length === 6393, 'Jumlah feature harus 6.393.');
assert(nodes.size === 5797, 'Jumlah node harus 5.797.');
assert(cafes.length === 6, 'Jumlah kafe harus enam.');

const start = nearest(3.614449, 98.675392);
const { distances } = shortestPaths(start.id);
const results = {};

for (const cafe of cafes) {
    const target = nearest(Number(cafe.latitude), Number(cafe.longitude));
    results[cafe.code] = start.snap_distance_m
        + distances.get(target.id)
        + target.snap_distance_m;
}

assertNear(results.K1, 816.578, 0.05, 'Jarak K1');
assertNear(results.K5, 2558.236, 0.05, 'Jarak K5');

const ordered = Object.entries(results).sort((left, right) => left[1] - right[1]);
assert(ordered[0][0] === 'K1', 'K1 harus menjadi rekomendasi tanpa filter.');

const strictFilter = cafes.filter(
    (cafe) => Number(cafe.rating) >= 4.8 && Number(cafe.review_count) >= 51
);
assert(
    strictFilter.length === 1 && strictFilter[0].code === 'K6',
    'Filter rating 4,8 dan 51 ulasan harus memilih K6.'
);

console.log('VALID');
console.log(`Feature jalan : ${graph.features.length.toLocaleString('id-ID')}`);
console.log(`Node graf     : ${nodes.size.toLocaleString('id-ID')}`);
console.log(`K1 total      : ${results.K1.toFixed(3)} m`);
console.log(`K5 total      : ${results.K5.toFixed(3)} m`);
console.log('Rekomendasi   : K1 tanpa filter; K6 untuk rating 4,8 dan 51 ulasan');

function getNode(coordinate) {
    const longitude = Number(coordinate[0]);
    const latitude = Number(coordinate[1]);
    const key = `${latitude.toFixed(7)},${longitude.toFixed(7)}`;

    if (nodeKeys.has(key)) return nodes.get(nodeKeys.get(key));

    const id = nodes.size + 1;
    const item = { id, latitude, longitude };
    nodeKeys.set(key, id);
    nodes.set(id, item);
    adjacency.set(id, []);
    return item;
}

function nearest(latitude, longitude) {
    let result = null;
    let minimum = Number.POSITIVE_INFINITY;

    for (const item of nodes.values()) {
        const distance = haversine(latitude, longitude, item.latitude, item.longitude);
        if (distance < minimum) {
            minimum = distance;
            result = item;
        }
    }

    return { ...result, snap_distance_m: minimum };
}

function shortestPaths(startNodeId) {
    const distances = new Map([[startNodeId, 0]]);
    const visited = new Set();
    const heap = new MinHeap();
    heap.push([0, startNodeId]);

    while (heap.size > 0) {
        const [distance, nodeId] = heap.pop();
        if (visited.has(nodeId) || distance > (distances.get(nodeId) ?? Infinity)) {
            continue;
        }

        visited.add(nodeId);
        for (const [neighborId, weight] of adjacency.get(nodeId) || []) {
            const candidate = distance + weight;
            if (candidate < (distances.get(neighborId) ?? Infinity)) {
                distances.set(neighborId, candidate);
                heap.push([candidate, neighborId]);
            }
        }
    }

    return { distances, visited };
}

function haversine(latitude1, longitude1, latitude2, longitude2) {
    const radius = 6371000;
    const radians = Math.PI / 180;
    const latitudeDelta = (latitude2 - latitude1) * radians;
    const longitudeDelta = (longitude2 - longitude1) * radians;
    const value = Math.sin(latitudeDelta / 2) ** 2
        + Math.cos(latitude1 * radians)
        * Math.cos(latitude2 * radians)
        * Math.sin(longitudeDelta / 2) ** 2;
    return 2 * radius * Math.asin(Math.min(1, Math.sqrt(value)));
}

function assert(condition, message) {
    if (!condition) throw new Error(message);
}

function assertNear(actual, expected, tolerance, label) {
    assert(
        Math.abs(actual - expected) <= tolerance,
        `${label} tidak sesuai: ${actual.toFixed(3)} m.`
    );
}
