/* Public site. The pages are server-rendered (resources/views/site); this only adds the maps,
   the coupon countdown and redirects for old links. */
const API = '/api/v1';
const $ = id => document.getElementById(id);

/* ====== OLD LINKS ====== */
// The site used to be one page with addresses like /#/kuponi/12. The strict pattern also keeps it from redirecting elsewhere.
const old = location.pathname === '/' && location.hash.match(/^#(\/(?:(?:kuponi|izdanja)(?:\/\d+)?|karta|o-projektu))(?:\/|$)/);
if (old) location.replace(old[1]);

/* ====== HELPERS ====== */
const pad = n => String(n).padStart(2, '0');
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
/** A coupon can be in several categories. */
const inCategory = (c, id) => (c.categories || []).some(cat => cat.id === id);

/* ====== MAPS ====== */
const pin = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><circle cx="12" cy="9.5" r="2.5" stroke="currentColor" stroke-width="2"/></svg>';

/** Google Maps link: opens the maps app on phones. Pin if we have one, else search the address. */
const mapsUrl = l => 'https://www.google.com/maps/search/?api=1&query='
  + encodeURIComponent(l.lat && l.lng ? `${l.lat},${l.lng}` : l.address);

/** Leaflet is only needed on coupon pages with mapped locations, so it loads on first use. */
let leafletReady = null;
function loadLeaflet() {
  leafletReady ??= new Promise((resolve, reject) => {
    const css = document.createElement('link');
    css.rel = 'stylesheet';
    css.href = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css';
    document.head.append(css);
    const js = document.createElement('script');
    js.src = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js';
    js.onload = resolve;
    js.onerror = () => { leafletReady = null; reject(); };
    document.head.append(js);
  });
  return leafletReady;
}

const ZAGREB = [45.8131, 15.9775];

/** Loads Leaflet and makes a map in #id. Resolves to null if Leaflet can't load or the page changed. */
async function makeMap(id, options = {}) {
  try { await loadLeaflet(); } catch { document.getElementById(id)?.remove(); return null; }
  const el = document.getElementById(id);
  if (!el) return null; // navigated away while loading
  const map = L.map(el, { scrollWheelZoom: false, ...options });
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap', maxZoom: 19 }).addTo(map);
  return map;
}

/** Shows all points; `extraZoom` zooms further in from that, centred on the same spot. */
function fitTo(map, points, extraZoom = 0) {
  if (!points.length) map.setView(ZAGREB, 13);
  else if (points.length === 1) map.setView(points[0], 16);
  else {
    map.fitBounds(points, { padding: [40, 40], maxZoom: 16, animate: false });
    if (extraZoom) map.setZoom(Math.min(map.getZoom() + extraZoom, 16), { animate: false });
  }
}

const directions = l => `<a class="pop-dir" href="${esc(mapsUrl(l))}" target="_blank" rel="noopener">Upute do ovdje →</a>`;

/** Small map on coupon and partner pages: one pin per location. */
async function showLocationsMap(locations) {
  const map = await makeMap('loc-map');
  if (!map) return;
  const icon = L.divIcon({ className: 'map-pin', html: pin, iconSize: [34, 34], iconAnchor: [17, 32], popupAnchor: [0, -28] });

  locations.forEach(l => L.marker([l.lat, l.lng], { icon }).addTo(map).bindPopup(
    `<strong>${esc(l.address)}</strong>${l.note ? `<br>${esc(l.note)}` : ''}<br>${directions(l)}`));
  fitTo(map, locations.map(l => [l.lat, l.lng]));
}

/** Karta: every mapped location of every visible coupon, filterable by category. */
async function showBigMap() {
  const [map, coupons] = await Promise.all([
    makeMap('big-map'),
    fetch(`${API}/coupons`, { headers: { Accept: 'application/json' } }).then(r => r.json()).then(j => j.data || []).catch(() => []),
  ]);
  if (!map) return;
  const layer = L.layerGroup().addTo(map);
  let activeCategory = null;

  const draw = fit => {
    layer.clearLayers();
    const visible = activeCategory ? coupons.filter(c => inCategory(c, activeCategory)) : coupons;
    // One marker per location; a titular's coupons share its locations.
    const byLocation = new Map();
    visible.forEach(c => (c.titular.locations || []).filter(l => l.lat && l.lng).forEach(l => {
      if (!byLocation.has(l.id)) byLocation.set(l.id, { l, titular: c.titular, list: [] });
      byLocation.get(l.id).list.push(c);
    }));

    const points = [];
    byLocation.forEach(({ l, titular, list }) => {
      // Marker = the titular's logo (initials if there's none), with a count when it has several coupons.
      const initials = titular.name.split(/\s+/).filter(w => /^\p{L}/u.test(w)).slice(0, 2).map(w => w[0]).join('').toUpperCase();
      const face = titular.logo_url ? `<img src="${esc(titular.logo_url)}" alt="">` : `<b>${esc(initials)}</b>`;
      const count = list.length > 1 ? `<i>${list.length}</i>` : '';
      const marker = L.marker([l.lat, l.lng], {
        icon: L.divIcon({ className: 'map-logo', html: `<span>${face}${count}</span>`, iconSize: [44, 52], iconAnchor: [22, 52], popupAnchor: [0, -50] }),
        title: titular.name,
      });
      marker.bindPopup(`
        <strong class="pop-t">${esc(titular.name)}</strong>
        <span class="pop-a">${esc(l.address)}${l.note ? ` · ${esc(l.note)}` : ''}</span>
        <ul class="pop-list">${list.map(c => `<li><a href="/kuponi/${c.id}">${c.discount ? `<b>${esc(c.discount)}</b> ` : ''}${esc(c.title)}</a></li>`).join('')}</ul>
        ${directions(l)}`, { minWidth: 220 });
      marker.addTo(layer);
      points.push([l.lat, l.lng]);
    });
    if (fit) fitTo(map, points);
  };
  draw(true);

  const chips = document.querySelectorAll('.chip');
  chips.forEach(btn => btn.addEventListener('click', () => {
    activeCategory = btn.dataset.cat ? Number(btn.dataset.cat) : null;
    chips.forEach(b => b.setAttribute('aria-pressed', String(b === btn)));
    draw(true);
  }));

  // "Where am I": a blue dot, and the map centres on it.
  let me = null;
  $('locate').addEventListener('click', () => map.locate({ setView: true, maxZoom: 15 }));
  map.on('locationfound', e => {
    me?.remove();
    me = L.circleMarker(e.latlng, { radius: 8, color: '#fff', weight: 3, fillColor: '#2a7fff', fillOpacity: 1 }).addTo(map);
  });
  map.on('locationerror', () => alert('Lokaciju nije moguće dohvatiti. Provjeri dopuštenja u pregledniku.'));
}

/* ====== REDEEMING ====== */
// A use is logged only by the click on "Iskoristi kupon". It is remembered in the browser, so refreshing
// or reopening the countdown continues it instead of logging another use and restarting the clock.
const storeKey = id => `kupon-${id}`;
function savedUse(id) {
  try { return JSON.parse(localStorage.getItem(storeKey(id))); } catch { return null; }
}

function bindRedeem(btn) {
  const { id, next } = btn.dataset;
  btn.addEventListener('click', async () => {
    if (savedUse(id)?.end > Date.now()) { location.href = next; return; } // still running
    btn.disabled = true;
    $('redeem-error').hidden = true;
    try {
      const res = await fetch(`${API}/coupons/${id}/redeem`, { method: 'POST', headers: { Accept: 'application/json' } });
      if (!res.ok) throw new Error(res.status);
      const { seconds, coupon } = (await res.json()).data;
      localStorage.setItem(storeKey(id), JSON.stringify({ end: Date.now() + seconds * 1000, total: seconds * 1000, code: coupon.code }));
      location.href = next;
    } catch {
      $('redeem-error').hidden = false;
      btn.disabled = false;
    }
  });
  // The back button can restore the page as it was left, with the button still disabled.
  window.addEventListener('pageshow', () => { btn.disabled = false; });
}

/** Small "there's more below" nudge; disappears once the Iskoristi kupon button is on screen. */
function bindScrollHint() {
  const cta = $('cta');
  const hint = $('scroll-hint');
  if (!('IntersectionObserver' in window)) return;
  hint.addEventListener('click', () => cta.scrollIntoView({ behavior: 'smooth', block: 'center' }));
  new IntersectionObserver(([entry]) => { hint.hidden = entry.isIntersecting; }).observe(cta);
}

function bindCopy(code) {
  const btn = $('rd-copy');
  btn.addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(code);
      btn.textContent = 'Kopirano!';
    } catch {
      btn.textContent = 'Ne ide, označi kod';
    }
    setTimeout(() => { btn.textContent = 'Kopiraj'; }, 2000);
  });
}

function startCountdown(el) {
  const use = savedUse(el.dataset.id);
  if (!use) { location.replace(el.dataset.back); return; } // opened without clicking "Iskoristi kupon"

  if (use.code && use.end > Date.now()) {
    el.classList.add('has-code');
    $('promo-code').textContent = use.code;
    $('promo').hidden = false;
    bindCopy(use.code);
  }

  let timer = null;
  function tick() {
    const ms = Math.max(0, use.end - Date.now());
    const left = Math.ceil(ms / 1000);
    $('pie').style.setProperty('--e', (360 * (1 - ms / use.total)).toFixed(2));
    $('left').textContent = pad(Math.floor(left / 60)) + ':' + pad(left % 60);
    if (ms === 0) {
      clearInterval(timer);
      $('rd-h').textContent = 'Kupon je istekao';
      $('rd-sub').hidden = false;
      $('rd-note').hidden = true;
      $('promo').hidden = true;
      $('rd-back').hidden = false;
    }
  }
  timer = setInterval(tick, 250);
  tick();
}

/* ====== START ====== */
if ($('loc-map')) showLocationsMap(JSON.parse($('loc-map').dataset.locations));
if ($('big-map')) showBigMap();
if ($('redeem')) { bindRedeem($('redeem')); bindScrollHint(); }
if ($('countdown')) startCountdown($('countdown'));
