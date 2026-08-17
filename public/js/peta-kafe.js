(() => {
    'use strict';

    const config = window.cafeMapConfig || {};
    const mapElement = document.getElementById('cafeMap');
    if (!mapElement || typeof L === 'undefined') return;

    const cafes = Array.isArray(config.cafes) ? config.cafes : [];
    const map = L.map(mapElement, { preferCanvas: true }).setView([3.612, 98.68], 14);
    const markers = new Map();
    const roadLayer = L.geoJSON(null, {
        style: {
            color: '#91a096',
            weight: 2.2,
            opacity: 0.55
        }
    }).addTo(map);
    let roadsVisible = true;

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
                fillOpacity: 0.04
            }
        }).addTo(map);
    });
    loadGeoJson(config.roadsUrl, (data) => roadLayer.addData(data));
    renderCafes(cafes);

    document.getElementById('fitCafeMap')?.addEventListener('click', fitAll);
    document.getElementById('toggleRoads')?.addEventListener('click', (event) => {
        roadsVisible = !roadsVisible;
        if (roadsVisible) {
            roadLayer.addTo(map);
            event.currentTarget.textContent = 'Sembunyikan jalan';
        } else {
            map.removeLayer(roadLayer);
            event.currentTarget.textContent = 'Tampilkan jalan';
        }
    });
    document.getElementById('cafeSearch')?.addEventListener('input', (event) => {
        renderList(filterCafes(event.target.value));
    });

    function renderCafes(items) {
        const bounds = [];

        for (const cafe of items) {
            const latitude = Number(cafe.latitude);
            const longitude = Number(cafe.longitude);
            if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) continue;

            const marker = L.marker([latitude, longitude], {
                icon: cafeIcon(cafe.category, cafe.price_basis)
            }).addTo(map);
            marker.bindPopup(popup(cafe));
            markers.set(String(cafe.id), marker);
            bounds.push(marker.getLatLng());
        }

        renderList(items);
        if (bounds.length) {
            map.fitBounds(L.latLngBounds(bounds), {
                padding: [45, 45],
                maxZoom: 15
            });
        }
    }

    function renderList(items) {
        const list = document.getElementById('cafeMapList');
        list.replaceChildren();

        if (!items.length) {
            const empty = document.createElement('p');
            empty.className = 'address';
            empty.textContent = 'Kafe tidak ditemukan.';
            list.appendChild(empty);
            return;
        }

        for (const cafe of items) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'map-list-item';
            button.innerHTML = `
                <strong>${escapeHtml(cafe.code)} · ${escapeHtml(cafe.name)}</strong>
                <span>${escapeHtml(cafe.category)} · ★ ${rating(cafe.rating)} · ${rupiah(cafe.representative_price)} · ${digitalLabel(cafe.digital_payment)}</span>
            `;
            button.addEventListener('click', () => {
                const marker = markers.get(String(cafe.id));
                if (!marker) return;
                map.flyTo(marker.getLatLng(), 17, { duration: .65 });
                marker.openPopup();
            });
            list.appendChild(button);
        }
    }

    function filterCafes(query) {
        const needle = String(query || '').trim().toLowerCase();
        if (!needle) return cafes;

        return cafes.filter((cafe) => [
            cafe.code,
            cafe.name,
            cafe.category,
            cafe.address
        ].some((value) => String(value || '').toLowerCase().includes(needle)));
    }

    function fitAll() {
        const points = [...markers.values()].map((marker) => marker.getLatLng());
        if (points.length) {
            map.fitBounds(L.latLngBounds(points), {
                padding: [45, 45],
                maxZoom: 15
            });
        }
    }

    function popup(cafe) {
        return `
            <div class="popup-card">
                <h3>${escapeHtml(cafe.code)} · ${escapeHtml(cafe.name)}</h3>
                <p>${escapeHtml(cafe.category)}</p>
                <p>${escapeHtml(cafe.address || 'Alamat belum tersedia')}</p>
                <div class="popup-meta">
                    <span>★ ${rating(cafe.rating)}</span>
                    <span>${rupiah(cafe.representative_price)}</span>
                    <span>${digitalLabel(cafe.digital_payment)}</span>
                </div>
                ${cafe.price_menu ? `<p><strong>Menu dasar:</strong> ${escapeHtml(cafe.price_menu)}</p>` : ''}
            </div>
        `;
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

    function rating(value) {
        const number = Number(value);
        return Number.isFinite(number) ? number.toFixed(1) : '—';
    }

    function rupiah(value) {
        if (value === null || value === undefined || value === '') return '—';
        const number = Number(value);
        return Number.isFinite(number) ? `Rp${number.toLocaleString('id-ID')}` : '—';
    }

    function digitalLabel(value) {
        if (value === null || value === undefined || value === '') return 'Belum diverifikasi';
        return Number(value) === 1 ? '✓ Digital' : '× Non-digital';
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
