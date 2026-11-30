<style>
    .leaflet-container { font-family: inherit; z-index: 0; background: #CFE9F2; }
    /* Tailwind's reset must not shrink map tiles; the outline rule hides hairline gaps between tiles. */
    .leaflet-container img.leaflet-tile { max-width: none !important; max-height: none !important; }
    .leaflet-tile { outline: 1px solid transparent; }
    .leaflet-container { cursor: grab; }
    .leaflet-dragging .leaflet-container, .leaflet-container.leaflet-drag-target { cursor: grabbing; }
    /* "Emerald" map: light-gray Esri tiles tinted green to match the CargoTrace theme */
    .tiles-emerald { filter: sepia(.8) hue-rotate(52deg) saturate(2.4) brightness(1.02); }
    .leaflet-popup-content-wrapper { border-radius: 14px; }
    .leaflet-control-layers, .leaflet-bar { border-radius: 12px !important; box-shadow: 0 6px 18px -6px rgba(15, 90, 67, .45) !important; }
    .map-hint { background: rgba(255, 255, 255, .88); border-radius: 10px; padding: 4px 10px; font-size: 11px; color: #0B3B30; box-shadow: 0 4px 12px -6px rgba(15, 90, 67, .5); }
</style>
<script>
/**
 * Curved line between two [lat, lng] points (quadratic Bezier that bulges north) so routes look like
 * flight/ship arcs instead of straight lines that cut through continents.
 */
window.arcPoints = function (a, b, steps) {
    steps = steps || 40;
    const dLat = b[0] - a[0], dLng = b[1] - a[1];
    const len = Math.sqrt(dLat * dLat + dLng * dLng);
    if (len < 0.001) { return [a, b]; }
    let pLat = -dLng / len, pLng = dLat / len;           // perpendicular direction
    if (pLat < 0) { pLat = -pLat; pLng = -pLng; }        // always bulge towards the north
    const ctrl = [(a[0] + b[0]) / 2 + pLat * len * 0.18, (a[1] + b[1]) / 2 + pLng * len * 0.18];
    const pts = [];
    for (let i = 0; i <= steps; i++) {
        const t = i / steps, u = 1 - t;
        pts.push([u * u * a[0] + 2 * u * t * ctrl[0] + t * t * b[0], u * u * a[1] + 2 * u * t * ctrl[1] + t * t * b[1]]);
    }
    return pts;
};

/**
 * Creates a world map: drag with the mouse, TWO-FINGER SWIPE on a touchpad to move the map,
 * pinch (or Ctrl + scroll) to zoom, mouse wheel to zoom, double-click to zoom, layer switcher with 7 map styles.
 */
window.createMap = function (id) {
    const map = L.map(id, {
        center: [15, 60], zoom: 2, minZoom: 2, worldCopyJump: true, zoomSnap: 0.25, zoomDelta: 0.5, wheelPxPerZoomLevel: 90,
        dragging: true, scrollWheelZoom: false, doubleClickZoom: true, touchZoom: true,
        boxZoom: true, keyboard: true, inertia: true, zoomControl: true,
    });

    const esri = function (name) { return 'https://server.arcgisonline.com/ArcGIS/rest/services/' + name + '/MapServer/tile/{z}/{y}/{x}'; };
    // Free Esri tile services (no API key). The "Canvas" maps only exist up to zoom 16, so they are scaled beyond that.
    const esriAttribution = 'Tiles &copy; Esri &mdash; Esri, DeLorme, NAVTEQ, TomTom, Intermap, USGS, NPS and the GIS User Community';
    const canvas = function (name, extra) {
        return L.tileLayer(esri(name), Object.assign({ maxNativeZoom: 16, maxZoom: 18, attribution: esriAttribution }, extra || {}));
    };
    const layers = {};

    layers[t('Emerald theme map')] = canvas('Canvas/World_Light_Gray_Base', { className: 'tiles-emerald' });
    layers[t('Colorful street map')] = L.tileLayer(esri('World_Street_Map'), { maxZoom: 18, attribution: esriAttribution });
    layers[t('Light map')] = canvas('Canvas/World_Light_Gray_Base');
    layers[t('Dark map')] = canvas('Canvas/World_Dark_Gray_Base');
    layers[t('Standard map (OpenStreetMap)')] = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    });
    layers[t('Terrain')] = L.tileLayer(esri('World_Topo_Map'), {
        maxZoom: 18,
        attribution: 'Tiles &copy; Esri &mdash; Esri, DeLorme, NAVTEQ, TomTom, Intermap, iPC, USGS, FAO, NPS, NRCAN, GeoBase, Kadaster NL, Ordnance Survey, Esri Japan, METI, Esri China (Hong Kong), and the GIS User Community',
    });
    layers[t('Satellite')] = L.tileLayer(esri('World_Imagery'), {
        maxZoom: 18,
        attribution: 'Tiles &copy; Esri &mdash; Source: Esri, i-cubed, USDA, USGS, AEX, GeoEye, Getmapping, Aerogrid, IGN, IGP, UPR-EGP, and the GIS User Community',
    });

    layers[t('Emerald theme map')].addTo(map);
    L.control.layers(layers, null, { position: 'topright', collapsed: true }).addTo(map);
    L.control.scale({ imperial: false }).addTo(map);

    const hint = L.control({ position: 'bottomleft' });
    hint.onAdd = function () {
        const div = L.DomUtil.create('div', 'map-hint');
        div.textContent = t('Two fingers: move the map · Pinch or Ctrl + scroll: zoom');
        return div;
    };
    hint.addTo(map);

    // Touchpad gestures: two-finger swipe => pan; pinch (sent by browsers as Ctrl + wheel) => zoom; mouse wheel => zoom.
    let pinch = 0;
    map.getContainer().addEventListener('wheel', function (e) {
        e.preventDefault();
        const isMouseWheel = e.deltaMode === 1 || (e.wheelDeltaY && e.wheelDeltaY % 120 === 0 && e.deltaX === 0 && !e.ctrlKey);
        if (e.ctrlKey || isMouseWheel) {
            pinch += (-e.deltaY) * (e.ctrlKey ? 0.04 : 0.0035 * (e.deltaMode === 1 ? 33 : 1));
            if (Math.abs(pinch) >= 0.25) {
                map.setZoomAround(map.mouseEventToContainerPoint(e), map.getZoom() + pinch, { animate: false });
                pinch = 0;
            }
        } else {
            map.panBy([e.deltaX, e.deltaY], { animate: false });
        }
    }, { passive: false });

    return map;
};
</script>
