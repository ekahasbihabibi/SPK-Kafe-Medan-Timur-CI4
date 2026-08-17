const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const source = fs.readFileSync(
    'public/js/kafe-terdekat-v2.js',
    'utf8'
);

function runMap(search) {
    const elements = new Map();
    const mapListeners = {};
    let replacementUrl = null;
    let startMarkerCount = 0;

    function element(id) {
        if (!elements.has(id)) {
            const listeners = {};
            elements.set(id, {
                id,
                value: '',
                hidden: false,
                disabled: false,
                textContent: '',
                style: {},
                addEventListener(type, callback) {
                    listeners[type] = callback;
                },
                trigger(type) {
                    listeners[type]?.({ currentTarget: this });
                },
                scrollIntoView() {},
                replaceChildren() {},
            });
        }

        return elements.get(id);
    }

    const map = {
        center: null,
        zoom: null,
        container: { style: {} },
        layers: new Set(),
        setView(center, zoom) {
            this.center = center;
            this.zoom = zoom;
            return this;
        },
        addLayer(layer) {
            this.layers.add(layer);
            return this;
        },
        removeLayer(layer) {
            this.layers.delete(layer);
            return this;
        },
        hasLayer(layer) {
            return this.layers.has(layer);
        },
        getContainer() {
            return this.container;
        },
        getZoom() {
            return this.zoom;
        },
        invalidateSize() {
            return this;
        },
        fitBounds(bounds, options = {}) {
            this.center = bounds.getCenter();
            this.zoom = options.maxZoom ?? 15;
            return this;
        },
        flyTo(center, zoom) {
            this.center = center;
            this.zoom = zoom;
            return this;
        },
        on(type, callback) {
            mapListeners[type] = callback;
            return this;
        },
    };

    function marker(latitude, longitude) {
        const instance = {
            latitude,
            longitude,
            addTo(layer) {
                layer.addLayer?.(this);
                return this;
            },
            bindPopup() {
                return this;
            },
            getLatLng() {
                return { lat: latitude, lng: longitude };
            },
            openPopup() {
                return this;
            },
        };

        return instance;
    }

    function bounds(points) {
        return {
            getCenter() {
                const total = points.reduce(
                    (sum, point) => ({
                        lat: sum.lat + Number(point.lat),
                        lng: sum.lng + Number(point.lng),
                    }),
                    { lat: 0, lng: 0 }
                );

                return {
                    lat: total.lat / points.length,
                    lng: total.lng / points.length,
                };
            },
            isValid() {
                return points.length > 0;
            },
        };
    }

    const layer = () => ({
        items: [],
        addTo(targetMap) {
            targetMap.addLayer(this);
            return this;
        },
        addLayer(item) {
            this.items.push(item);
            return this;
        },
        addData() {
            return this;
        },
    });

    const context = {
        console,
        URLSearchParams,
        setTimeout,
        clearTimeout,
        fetch: async () => ({
            ok: true,
            json: async () => ({ type: 'FeatureCollection', features: [] }),
        }),
        document: {
            getElementById: element,
            querySelectorAll: () => [],
            createElement: () => element(`generated-${elements.size}`),
        },
        window: {
            cafeRouteConfig: {
                cafes: [{
                    id: 1,
                    code: 'K1',
                    name: 'Golden Bells',
                    category: 'Cafe',
                    latitude: 3.6153161,
                    longitude: 98.680365,
                }],
                endpoint: '/routing/dijkstra',
                boundaryUrl: '/boundary.geojson',
                roadsUrl: '/roads.geojson',
            },
            location: {
                search,
                pathname: '/kafe-terdekat',
                hash: '',
            },
            history: {
                replaceState(_state, _title, url) {
                    replacementUrl = url;
                },
            },
            setTimeout(callback) {
                callback();
            },
            addEventListener(type, callback) {
                if (type === 'load') callback();
            },
        },
        L: {
            map: () => map,
            layerGroup: layer,
            geoJSON: layer,
            tileLayer: layer,
            marker: ([latitude, longitude]) => marker(latitude, longitude),
            circleMarker: ([latitude, longitude]) => {
                startMarkerCount += 1;
                return marker(latitude, longitude);
            },
            latLngBounds: bounds,
            divIcon: (options) => options,
            featureGroup: () => ({ getBounds: () => bounds([]) }),
        },
    };

    vm.runInNewContext(source, context);

    return {
        elements,
        map,
        replacementUrl,
        startMarkerCount,
    };
}

const invalid = runMap('?latitude=0&longitude=0&min_rating=4.5');
assert.equal(invalid.startMarkerCount, 0);
assert.equal(
    invalid.elements.get('startCoordinate').textContent,
    'Lokasi awal belum dipilih.'
);
assert.equal(invalid.replacementUrl, '/kafe-terdekat?min_rating=4.5');
assert.ok(Number(invalid.map.center.lat) > 3);
assert.ok(Number(invalid.map.center.lng) > 98);

const initial = runMap('');
assert.equal(initial.startMarkerCount, 0);
assert.ok(Number(initial.map.center.lat) > 3);
assert.ok(Number(initial.map.center.lng) > 98);

initial.elements.get('pickOnMap').trigger('click');
assert.equal(initial.map.zoom, 15);
assert.equal(initial.map.container.style.cursor, 'crosshair');
assert.equal(
    initial.elements.get('startCoordinate').textContent,
    'Klik lokasi awal pada peta.'
);

console.log('Map initialization regression test: VALID');
