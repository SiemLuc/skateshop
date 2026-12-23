// The map with the skate spots. Loaded on its own (import() in app.js), so pages without it
// don't download Leaflet.
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

/**
 * Draw the map in el with a pin per spot, zoomed so every spot fits.
 * onPick(i) runs when a pin is clicked. Returns pick(i), which marks spot i as the chosen one.
 */
export function spotMap(el, spots, onPick) {
    const map = L.map(el, { scrollWheelZoom: false, attributionControl: true });

    // OpenStreetMap's own tiles, made dark in app.css (.spot-tiles). The credit line is required.
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        className: 'spot-tiles',
        maxZoom: 19,
    }).addTo(map);

    const pins = spots.map((spot, i) => {
        const label = document.createElement('span');
        label.textContent = spot.label;

        const marker = L.marker([spot.lat, spot.lng], {
            title: spot.name,
            icon: L.divIcon({ className: 'spot-pin', html: `<i></i>${label.outerHTML}`, iconSize: [0, 0] }),
        }).addTo(map);
        marker.on('click', () => onPick(i));

        return marker;
    });

    map.fitBounds(L.latLngBounds(spots.map((spot) => [spot.lat, spot.lng])), { padding: [60, 60] });

    return (chosen) => pins.forEach((pin, i) => {
        pin.getElement()?.classList.toggle('is-picked', i === chosen);
        pin.setZIndexOffset(i === chosen ? 1000 : 0);
    });
}
