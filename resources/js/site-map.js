import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const element = document.getElementById('clubs-map');

/** Distance (en pixels) sous laquelle deux gouvernorats sont regroupés. */
const GROUP_DISTANCE = 38;

if (element) {
    const markers = JSON.parse(element.dataset.markers || '[]');
    const clubsLabel = element.dataset.clubsLabel || '';
    const viewLabel = element.dataset.viewLabel || '';
    const tunisia = L.latLngBounds([[30.2, 7.5], [37.6, 11.7]]);

    const map = L.map(element, { scrollWheelZoom: false, minZoom: 5, maxZoom: 11, zoomSnap: 0.25, zoomControl: true, maxBounds: tunisia.pad(0.35) });
    map.fitBounds(tunisia);

    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 11,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a>',
    }).addTo(map);

    const layer = L.layerGroup().addTo(map);

    /** Pastille portant le nombre de clubs. */
    const badge = (count, active) => {
        const size = Math.min(44, 30 + Math.round(Math.sqrt(count) * 1.5));
        const content = document.createElement('span');
        content.textContent = String(count);

        return L.divIcon({ className: `club-badge${active ? ' is-active' : ''}`, html: content, iconSize: [size, size] });
    };

    // Contenu construit en DOM (textContent) : aucune donnée n'est interprétée comme du HTML.
    const popupFor = (item) => {
        const popup = document.createElement('div');
        const title = document.createElement('strong');
        title.textContent = item.name;
        const count = document.createElement('div');
        count.textContent = `${item.count} ${clubsLabel}`;
        const link = document.createElement('a');
        link.href = item.url;
        link.textContent = viewLabel;
        link.style.fontWeight = '700';
        popup.append(title, count, link);

        return popup;
    };

    /** Regroupe les gouvernorats trop proches à ce niveau de zoom, les plus fournis d'abord. */
    const groupsAtZoom = () => {
        const groups = [];

        [...markers].sort((a, b) => b.count - a.count).forEach((item) => {
            const point = map.latLngToLayerPoint([item.lat, item.lng]);
            const near = map.getZoom() < map.getMaxZoom() ? groups.find((group) => group.point.distanceTo(point) < GROUP_DISTANCE) : undefined;

            if (near) {
                near.items.push(item);
            } else {
                groups.push({ point, items: [item] });
            }
        });

        return groups;
    };

    const draw = () => {
        layer.clearLayers();

        groupsAtZoom().forEach(({ items }) => {
            const total = items.reduce((sum, item) => sum + Number(item.count), 0);
            const label = `${items.map((item) => item.name).join(', ')} (${total})`;
            const marker = L.marker([items[0].lat, items[0].lng], { icon: badge(total, items.some((item) => item.active)), title: label, alt: label }).addTo(layer);

            if (items.length === 1) {
                marker.bindPopup(popupFor(items[0]));
            } else {
                marker.on('click', () => map.fitBounds(L.latLngBounds(items.map((item) => [item.lat, item.lng])), { padding: [60, 60] }));
            }
        });
    };

    map.on('zoomend', draw);
    draw();
}
