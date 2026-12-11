/**
 * Pencarian lokasi dengan dua penyedia:
 *  - Google Maps Places (API baru) bila GOOGLE_MAPS_API_KEY diisi,
 *  - Photon (OpenStreetMap, gratis tanpa key) sebagai default.
 * Input manual selalu bisa dipakai, apa pun penyedianya.
 *
 * Konfigurasi dibaca dari <meta name="maps-config" content='{...}'>.
 */

const config = (() => {
    try {
        return JSON.parse(document.querySelector('meta[name="maps-config"]')?.getAttribute('content') || '{}');
    } catch {
        return {};
    }
})();

export const mapsProvider = config.provider || 'none';

let googleLoader = null;

/** Muat Google Maps JS sekali saja (loading=async, aman untuk CSP & Safari). */
function loadGoogle() {
    if (googleLoader) return googleLoader;

    googleLoader = new Promise((resolve, reject) => {
        if (window.google?.maps?.importLibrary) {
            resolve(window.google.maps);
            return;
        }

        const callback = `__itMapsReady${Date.now()}`;
        window[callback] = () => {
            delete window[callback];
            resolve(window.google.maps);
        };

        const params = new URLSearchParams({
            key: config.googleKey,
            v: 'weekly',
            libraries: 'places',
            language: config.language || 'id',
            region: config.region || 'ID',
            loading: 'async',
            callback,
        });

        const script = document.createElement('script');
        script.src = `https://maps.googleapis.com/maps/api/js?${params}`;
        script.async = true;
        script.onerror = () => reject(new Error('Google Maps gagal dimuat'));
        document.head.appendChild(script);
    }).catch((error) => {
        googleLoader = null;
        throw error;
    });

    return googleLoader;
}

let sessionToken = null;

async function searchGoogle(query) {
    const maps = await loadGoogle();
    const { AutocompleteSuggestion, AutocompleteSessionToken } = await maps.importLibrary('places');
    sessionToken ??= new AutocompleteSessionToken();

    const { suggestions } = await AutocompleteSuggestion.fetchAutocompleteSuggestions({
        input: query,
        sessionToken,
        language: config.language || 'id',
        region: (config.region || 'ID').toLowerCase(),
    });

    return suggestions
        .map((s) => s.placePrediction)
        .filter(Boolean)
        .map((p) => ({
            id: p.placeId,
            name: p.mainText?.text || p.text?.text || '',
            address: p.secondaryText?.text || '',
            lat: null,
            lng: null,
            place_id: p.placeId,
            _prediction: p,
        }));
}

/** Lengkapi koordinat & alamat dari Google setelah dipilih. */
async function resolveGoogle(item) {
    if (!item._prediction) return item;

    try {
        const place = item._prediction.toPlace();
        await place.fetchFields({ fields: ['displayName', 'formattedAddress', 'location'] });
        sessionToken = null; // Satu sesi = ketik + pilih (hemat kuota).

        return {
            name: place.displayName || item.name,
            address: place.formattedAddress || item.address,
            lat: place.location?.lat() ?? null,
            lng: place.location?.lng() ?? null,
            place_id: item.place_id,
        };
    } catch {
        return { name: item.name, address: item.address, lat: null, lng: null, place_id: item.place_id };
    }
}

async function searchPhoton(query, signal) {
    const base = (config.photonUrl || 'https://photon.komoot.io').replace(/\/$/, '');
    // Bias ke Indonesia tanpa membatasi hasil luar negeri. lang=default memakai nama lokal
    // (mis. "Nusa Tenggara Timur"), bukan terjemahan Inggris dari Accept-Language browser.
    const params = new URLSearchParams({ q: query, limit: '7', lat: '-2.5', lon: '118', lang: 'default' });
    const response = await fetch(`${base}/api/?${params}`, { signal, credentials: 'omit' });

    if (!response.ok) throw new Error('Photon error');

    const data = await response.json();

    return (data.features || []).map((f) => {
        const p = f.properties || {};
        const [lng, lat] = f.geometry?.coordinates || [];
        const street = [p.street, p.housenumber].filter(Boolean).join(' ');
        const address = [street, p.district, p.city || p.county, p.state, p.country]
            .filter((part, i, all) => part && part !== p.name && all.indexOf(part) === i)
            .join(', ');

        return {
            id: `${p.osm_type}${p.osm_id}`,
            name: p.name || street || p.city || query,
            address,
            lat: typeof lat === 'number' ? lat : null,
            lng: typeof lng === 'number' ? lng : null,
            place_id: p.osm_id ? `osm:${p.osm_type}${p.osm_id}` : null,
        };
    });
}

/**
 * Cari lokasi. Mengembalikan [] bila penyedia nonaktif atau gagal, sehingga
 * input manual tetap bisa dipakai.
 */
export async function searchPlaces(query, signal) {
    const q = String(query || '').trim();
    if (q.length < 2) return [];

    try {
        if (mapsProvider === 'google' && config.googleKey) return await searchGoogle(q);
        if (mapsProvider === 'photon') return await searchPhoton(q, signal);
    } catch (error) {
        if (error?.name !== 'AbortError') console.warn('[lokasi]', error?.message || error);
    }

    return [];
}

export async function resolvePlace(item) {
    if (mapsProvider === 'google') return resolveGoogle(item);
    const { name, address, lat, lng, place_id } = item;
    return { name, address, lat, lng, place_id };
}

/** Link Google Maps untuk satu titik (tanpa API key). */
export function mapsLink(place) {
    if (!place?.name) return null;
    const params = new URLSearchParams({ api: '1' });

    if (place.lat != null && place.lng != null) {
        params.set('query', `${place.lat},${place.lng}`);
    } else {
        params.set('query', [place.name, place.address].filter(Boolean).join(', '));
    }

    if (place.place_id && !String(place.place_id).startsWith('osm:')) params.set('query_place_id', place.place_id);

    return `https://www.google.com/maps/search/?${params}`;
}

function point(place) {
    if (place.lat != null && place.lng != null) return `${place.lat},${place.lng}`;
    return [place.name, place.address].filter(Boolean).join(', ');
}

/** Link rute Google Maps dari A ke B (dengan titik singgah opsional). */
export function directionsLink(stops) {
    const valid = (stops || []).filter((s) => s?.name);
    if (valid.length === 0) return null;
    if (valid.length === 1) return mapsLink(valid[0]);

    const params = new URLSearchParams({
        api: '1',
        origin: point(valid[0]),
        destination: point(valid[valid.length - 1]),
        travelmode: 'driving',
    });

    const waypoints = valid.slice(1, -1).slice(0, 9).map(point);
    if (waypoints.length) params.set('waypoints', waypoints.join('|'));

    return `https://www.google.com/maps/dir/?${params}`;
}
