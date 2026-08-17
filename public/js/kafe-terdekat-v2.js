(() => {
    'use strict';

    const config = window.cafeRouteConfig || {};
    const mapElement = document.getElementById('routeMap');
    if (!mapElement || typeof L === 'undefined') return;

    const map = L.map(mapElement, { preferCanvas: true }).setView([3.612, 98.68], 14);
    const cafeLayer = L.layerGroup().addTo(map);
    const roadLayer = L.geoJSON(null, {
        style: {
            color: '#96a198',
            weight: 2.2,
            opacity: 0.55
        }
    }).addTo(map);
    const cafes = Array.isArray(config.cafes) ? config.cafes : [];
    const cafePoints = [];
    let roadsVisible = true;
    let pickMode = false;
    let startPosition = null;
    let startMarker = null;
    let routeLayer = null;
    let connectorLayer = null;
    let destinationMarker = null;

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);

    loadGeoJson(config.boundaryUrl, (data) => {
        L.geoJSON(data, {
            style: {
                color: '#256a50',
                weight: 2,
                dashArray: '7 6',
                fillColor: '#77aa89',
                fillOpacity: 0.035
            }
        }).addTo(map);
    });
    loadGeoJson(config.roadsUrl, (data) => roadLayer.addData(data));
    renderCafeMarkers();
    restoreFilters();
    window.setTimeout(() => {
        map.invalidateSize();
        if (!startPosition) fitAll();
    }, 100);
    window.addEventListener('load', () => {
        map.invalidateSize();
        if (!startPosition) fitAll();
    }, { once: true });

    document.getElementById('useUmsu')?.addEventListener('click', () => {
        setStart(3.614449, 98.675392, 'Titik UMSU');
    });
    document.getElementById('useDeviceLocation')?.addEventListener('click', useDeviceLocation);
    document.getElementById('pickOnMap')?.addEventListener('click', () => {
        pickMode = true;
        map.getContainer().style.cursor = 'crosshair';
        setCoordinateText('Klik lokasi awal pada peta.');
        focusPickArea();
    });
    document.getElementById('findCafeRoute')?.addEventListener('click', findRoute);
    document.getElementById('resetCafeRoute')?.addEventListener('click', reset);
    document.getElementById('fitRouteMap')?.addEventListener('click', fitAll);
    document.getElementById('toggleRouteRoads')?.addEventListener('click', (event) => {
        roadsVisible = !roadsVisible;
        if (roadsVisible) {
            roadLayer.addTo(map);
            event.currentTarget.textContent = 'Jaringan jalan';
        } else {
            map.removeLayer(roadLayer);
            event.currentTarget.textContent = 'Tampilkan jalan';
        }
    });
    map.on('click', (event) => {
        if (!pickMode) return;
        pickMode = false;
        map.getContainer().style.cursor = '';
        setStart(event.latlng.lat, event.latlng.lng, 'Titik pilihan peta');
    });

    function renderCafeMarkers() {
        for (const cafe of cafes) {
            const latitude = Number(cafe.latitude);
            const longitude = Number(cafe.longitude);
            if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) continue;

            const marker = L.marker([latitude, longitude], {
                icon: cafeIcon(cafe.category, cafe.price_basis)
            }).addTo(cafeLayer);
            marker.bindPopup(`
                <div class="popup-card">
                    <h3>${escapeHtml(cafe.code)} · ${escapeHtml(cafe.name)}</h3>
                    <p>${escapeHtml(cafe.category)}</p>
                    <div class="popup-meta">
                        <span>★ ${rating(cafe.rating)}</span>
                        <span>${rupiah(cafe.representative_price)}</span>
                        <span>${digitalLabel(cafe.digital_payment)}</span>
                    </div>
                    ${cafe.cheapest_menu ? `<p><b>Termurah:</b> ${escapeHtml(cafe.cheapest_menu.menu_name)} · ${rupiah(cafe.cheapest_menu.price)}</p>` : ''}
                </div>
            `);
            cafePoints.push(marker.getLatLng());
        }

        fitAll();
    }

    function setStart(latitude, longitude, label) {
        startPosition = {
            latitude: Number(latitude),
            longitude: Number(longitude)
        };
        if (startMarker) map.removeLayer(startMarker);

        startMarker = L.circleMarker([startPosition.latitude, startPosition.longitude], {
            radius: 9,
            color: '#ffffff',
            weight: 3,
            fillColor: '#1d6fd8',
            fillOpacity: 1
        }).addTo(map).bindPopup(escapeHtml(label));
        setCoordinateText(
            `${label}: ${startPosition.latitude.toFixed(7)}, ${startPosition.longitude.toFixed(7)}`
        );
        hideError();
        map.flyTo(startMarker.getLatLng(), Math.max(map.getZoom(), 15), { duration: .5 });
    }

    function useDeviceLocation() {
        if (!navigator.geolocation) {
            showError('Peramban tidak mendukung geolokasi.');
            return;
        }

        setCoordinateText('Mengambil lokasi perangkat…');
        navigator.geolocation.getCurrentPosition(
            (position) => setStart(
                position.coords.latitude,
                position.coords.longitude,
                'Lokasi perangkat'
            ),
            () => showError(
                'Lokasi perangkat tidak dapat diakses. Izinkan akses lokasi atau pilih titik pada peta.'
            ),
            {
                enableHighAccuracy: true,
                timeout: 12000,
                maximumAge: 30000
            }
        );
    }

    async function findRoute() {
        if (!startPosition) {
            showError('Pilih lokasi awal terlebih dahulu.');
            return;
        }

        hideError();
        setLoading(true);
        document.getElementById('routeResult').hidden = true;

        const payload = {
            lat: startPosition.latitude,
            lng: startPosition.longitude,
            min_rating: document.getElementById('minRating').value,
            max_price: document.getElementById('maxPrice').value,
            digital_payment: document.getElementById('digitalPayment').value,
            category: document.getElementById('cafeCategory').value
        };

        try {
            const response = await fetch(config.endpoint, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(payload)
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.error || 'Perhitungan rute gagal.');
            renderResult(data);
        } catch (error) {
            showError(error.message);
        } finally {
            setLoading(false);
        }
    }

    function renderResult(data) {
        clearRouteLayers();

        routeLayer = L.geoJSON(data.route, {
            style: {
                color: '#d6332f',
                weight: 6,
                opacity: .92
            }
        }).addTo(map);
        connectorLayer = L.geoJSON(data.access_connectors, {
            style: {
                color: '#4e5d53',
                weight: 3,
                dashArray: '6 7',
                opacity: .8
            }
        }).addTo(map);
        destinationMarker = L.marker(
            [Number(data.cafe.latitude), Number(data.cafe.longitude)],
            { icon: cafeIcon(data.cafe.category, data.cafe.price_basis) }
        ).addTo(map).bindPopup(
            `<b>${escapeHtml(data.cafe.code)} · ${escapeHtml(data.cafe.name)}</b>`
        );

        const layers = [routeLayer, connectorLayer, destinationMarker];
        if (startMarker) layers.push(startMarker);
        const bounds = L.featureGroup(layers).getBounds();
        if (bounds.isValid()) map.fitBounds(bounds, { padding: [50, 50] });

        setText('resultCode', data.cafe.code);
        setText('resultCafeName', data.cafe.name);
        setText('resultCafeAddress', data.cafe.address || 'Alamat belum tersedia');
        setText('resultDistance', `${number(data.distance_m, 3)} m`);
        setText('resultRating', `★ ${rating(data.cafe.rating)}`);
        setText('resultPrice', rupiah(data.cafe.representative_price));
        setText('resultDigital', digitalLabel(data.cafe.digital_payment));
        setText('resultNodes', `${data.statistics.route_nodes} node`);
        setText('resultPriceBasis', data.cafe.price_basis || 'Harga representatif');
        setText('resultPriceMenu', data.cafe.price_menu || 'Menu dasar belum ditetapkan');
        if (data.cafe.cheapest_menu) {
            setText('resultCheapestMenuName', data.cafe.cheapest_menu.menu_name || '-');
            setText('resultCheapestMenuPrice', rupiah(data.cafe.cheapest_menu.price));
        } else {
            setText('resultCheapestMenuName', 'Belum tersedia');
            setText('resultCheapestMenuPrice', '-');
        }
        const resultMenuLink = document.getElementById('resultMenuLink');
        if (resultMenuLink) {
            resultMenuLink.href = `${window.cafeRouteConfig.baseUrl}daftar-menu?cafe_code=${encodeURIComponent(data.cafe.code)}`;
        }
        setText('startSnap', `${number(data.start.snap_distance_m, 3)} m`);
        setText('graphDistance', `${number(data.graph_distance_m, 3)} m`);
        setText('targetSnap', `${number(data.target.snap_distance_m, 3)} m`);
        setText('totalDistance', `${number(data.distance_m, 3)} m`);
        setText(
            'processedNodes',
            `${countLabel(data.statistics.visited_nodes)} node diproses dari ${countLabel(data.statistics.total_nodes)} node graf.`
        );
        renderAlternatives(data.alternatives || []);

        const result = document.getElementById('routeResult');
        result.hidden = false;
        result.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function renderAlternatives(items) {
        const list = document.getElementById('alternativeList');
        list.replaceChildren();

        items.forEach((item, index) => {
            const row = document.createElement('div');
            row.className = 'alternative-row';
            row.innerHTML = `
                <div>
                    <strong>${index + 1}. ${escapeHtml(item.code)} · ${escapeHtml(item.name)}</strong><br>
                    <small>★ ${rating(item.rating)} · ${rupiah(item.representative_price)} · ${digitalLabel(item.digital_payment)} · ${countLabel(item.route_nodes)} node jalur</small>
                    ${item.cheapest_menu ? `<br><small><b>Menu termurah:</b> ${escapeHtml(item.cheapest_menu.menu_name)} · ${rupiah(item.cheapest_menu.price)}</small>` : ''}
                </div>
                <span class="alternative-distance">${number(item.distance_m, 3)} m</span>
            `;
            list.appendChild(row);
        });
    }

    function restoreFilters() {
        const params = new URLSearchParams(window.location.search);
        setValue('minRating', params.get('min_rating'));
        setValue('maxPrice', params.get('max_price'));
        setValue('digitalPayment', params.get('digital_payment'));
        setValue('cafeCategory', params.get('category'));

        const latitudeValue = params.get('latitude');
        const longitudeValue = params.get('longitude');

        if (
            latitudeValue === null
            || longitudeValue === null
            || latitudeValue.trim() === ''
            || longitudeValue.trim() === ''
        ) {
            return;
        }

        const latitude = Number(latitudeValue);
        const longitude = Number(longitudeValue);

        if (
            Number.isFinite(latitude)
            && Number.isFinite(longitude)
            && latitude >= -90
            && latitude <= 90
            && longitude >= -180
            && longitude <= 180
            && !(latitude === 0 && longitude === 0)
        ) {
            setStart(latitude, longitude, 'Lokasi dari pencarian');
            return;
        }

        params.delete('latitude');
        params.delete('longitude');
        const query = params.toString();
        window.history.replaceState(
            null,
            '',
            `${window.location.pathname}${query ? `?${query}` : ''}${window.location.hash}`
        );
        setCoordinateText('Lokasi awal belum dipilih.');
        fitAll();
    }

    function reset() {
        pickMode = false;
        startPosition = null;
        map.getContainer().style.cursor = '';
        if (startMarker) {
            map.removeLayer(startMarker);
            startMarker = null;
        }
        clearRouteLayers();
        setValue('minRating', '');
        setValue('maxPrice', '');
        setValue('digitalPayment', '');
        setValue('cafeCategory', '');
        setCoordinateText('Lokasi awal belum dipilih.');
        document.getElementById('routeResult').hidden = true;
        hideError();
        fitAll();
    }

    function clearRouteLayers() {
        [routeLayer, connectorLayer, destinationMarker].forEach((layer) => {
            if (layer && map.hasLayer(layer)) map.removeLayer(layer);
        });
        routeLayer = null;
        connectorLayer = null;
        destinationMarker = null;
    }

    function fitAll() {
        map.invalidateSize();
        const points = [...cafePoints];
        if (startMarker) points.push(startMarker.getLatLng());
        if (!points.length) return;
        map.fitBounds(L.latLngBounds(points), {
            padding: [45, 45],
            maxZoom: 15
        });
    }

    function focusPickArea() {
        map.invalidateSize();

        if (startMarker) {
            map.flyTo(
                startMarker.getLatLng(),
                Math.max(map.getZoom(), 16),
                { duration: .55 }
            );
            return;
        }

        if (cafePoints.length) {
            const cafeBounds = L.latLngBounds(cafePoints);
            map.flyTo(cafeBounds.getCenter(), 15, { duration: .55 });
            return;
        }

        map.flyTo([3.612, 98.68], 15, { duration: .55 });
    }

    function cafeIcon(category, priceBasis = '') {
        const type = cafeType(category, priceBasis);
        const file = type === 'restaurant'
            ? 'pin-restaurant.png'
            : type === 'coffee-shop'
                ? 'pin-coffee-shop.png'
                : 'pin-cafe.png';

        return L.icon({
            iconUrl: `${config.baseUrl || ''}images/${file}`,
            iconSize: [30, 48],
            iconAnchor: [15, 46],
            popupAnchor: [0, -42]
        });
    }

    function cafeType(category, priceBasis = '') {
        const normalized = String(category || '').trim().toLowerCase();

        if (normalized.includes('coffee shop') || normalized.includes('coffee') || normalized.includes('kopi')) {
            return 'coffee-shop';
        }

        if (normalized.includes('restaurant') || normalized.includes('resto')) {
            return 'restaurant';
        }

        return 'cafe';
    }

    async function loadGeoJson(url, callback) {
        if (!url) return;
        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/geo+json, application/json' }
            });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            callback(await response.json());
        } catch (error) {
            console.error('GeoJSON gagal dimuat:', error);
        }
    }

    function setLoading(value) {
        document.getElementById('routeLoading').hidden = !value;
        document.getElementById('findCafeRoute').disabled = value;
    }

    function showError(message) {
        const box = document.getElementById('routeError');
        box.textContent = message;
        box.hidden = false;
    }

    function hideError() {
        const box = document.getElementById('routeError');
        box.textContent = '';
        box.hidden = true;
    }

    function setCoordinateText(value) {
        document.getElementById('startCoordinate').textContent = value;
    }

    function setText(id, value) {
        const element = document.getElementById(id);
        if (element) element.textContent = value;
    }

    function setValue(id, value) {
        const element = document.getElementById(id);
        if (element && value !== null && value !== undefined) element.value = value;
    }

    function rating(value) {
        const parsed = Number(value);
        return Number.isFinite(parsed) ? parsed.toFixed(1) : '—';
    }

    function countLabel(value) {
        const parsed = Number(value);
        return Number.isFinite(parsed) ? parsed.toLocaleString('id-ID') : '—';
    }

    function rupiah(value) {
        if (value === null || value === undefined || value === '') return '—';
        const parsed = Number(value);
        return Number.isFinite(parsed) ? `Rp${parsed.toLocaleString('id-ID')}` : '—';
    }

    function digitalLabel(value) {
        if (value === null || value === undefined || value === '') return 'Belum diverifikasi';
        return Number(value) === 1 ? '✓ Digital' : '× Non-digital';
    }

    function number(value, decimals) {
        const parsed = Number(value);
        return Number.isFinite(parsed)
            ? parsed.toLocaleString('id-ID', {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals
            })
            : '0';
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>'"]/g, (character) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            "'": '&#39;',
            '"': '&quot;'
        })[character]);
    }
})();
