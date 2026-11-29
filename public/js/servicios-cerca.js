// "¿Qué hay cerca?" en el detalle del cuarto: busca en OpenStreetMap (Overpass) desde el navegador
(function () {
    'use strict';
    var caja = document.getElementById('serviciosCerca');
    if (!caja) return;
    var lat = parseFloat(caja.dataset.lat), lng = parseFloat(caja.dataset.lng);
    var lista = document.getElementById('serviciosLista');
    var RADIO = 900;
    var FILTROS = {
        mercado: ['amenity=marketplace'],
        supermercado: ['shop=supermarket', 'shop=convenience'],
        farmacia: ['amenity=pharmacy', 'shop=chemist'],
        lavanderia: ['shop=laundry', 'shop=dry_cleaning'],
        imprenta: ['shop=copyshop', 'shop=stationery', 'craft=printer'],
        cajero: ['amenity=atm', 'amenity=bank', 'amenity=bureau_de_change'],
        gimnasio: ['leisure=fitness_centre', 'leisure=sports_centre'],
        comida: ['amenity=restaurant', 'amenity=fast_food', 'amenity=cafe'],
    };
    var NOMBRES = { mercado: 'mercado', supermercado: 'tienda o supermercado', farmacia: 'farmacia', lavanderia: 'lavandería', imprenta: 'fotocopias o librería', cajero: 'cajero o banco', gimnasio: 'gimnasio', comida: 'lugar de menú' };
    var BUSQUEDA = { mercado: 'mercado', supermercado: 'supermercado', farmacia: 'farmacia', lavanderia: 'lavandería', imprenta: 'fotocopias', cajero: 'cajero', gimnasio: 'gimnasio', comida: 'menú restaurante' };
    var capa = null;

    function metros(a, b, c, d) {
        var R = 6371000, r = Math.PI / 180;
        var x = Math.sin((c - a) * r / 2), y = Math.sin((d - b) * r / 2);
        return Math.round(2 * R * Math.asin(Math.sqrt(x * x + Math.cos(a * r) * Math.cos(c * r) * y * y)));
    }
    function esc(t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; }
    function enlaceGoogle(tipo) {
        return 'https://www.google.com/maps/search/' + encodeURIComponent(BUSQUEDA[tipo]) + '/@' + lat + ',' + lng + ',16z';
    }
    function consulta(tipo) {
        var partes = FILTROS[tipo].map(function (f) {
            var kv = f.split('=');
            return 'nwr["' + kv[0] + '"="' + kv[1] + '"](around:' + RADIO + ',' + lat + ',' + lng + ');';
        }).join('');
        return '[out:json][timeout:12];(' + partes + ');out center 40;';
    }
    function buscar(tipo) {
        var guardado = null;
        try { guardado = JSON.parse(sessionStorage.getItem('cerca:' + lat + ',' + lng + ':' + tipo)); } catch (e) {}
        if (guardado) return Promise.resolve(guardado);
        return fetch('https://overpass-api.de/api/interpreter', { method: 'POST', body: 'data=' + encodeURIComponent(consulta(tipo)), headers: { 'Content-Type': 'application/x-www-form-urlencoded' } })
            .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
            .then(function (d) {
                var vistos = {};
                var lugares = (d.elements || []).map(function (e) {
                    var la = e.lat || (e.center && e.center.lat), lo = e.lon || (e.center && e.center.lon);
                    var n = (e.tags && (e.tags.name || e.tags.brand)) || '';
                    return { nombre: n || ('Sin nombre (' + NOMBRES[tipo] + ')'), lat: la, lng: lo, m: metros(lat, lng, la, lo) };
                }).filter(function (l) {
                    if (!l.lat) return false;
                    var k = l.nombre + Math.round(l.m / 30);
                    if (vistos[k]) return false;
                    return (vistos[k] = true);
                }).sort(function (a, b) { return a.m - b.m; }).slice(0, 8);
                try { sessionStorage.setItem('cerca:' + lat + ',' + lng + ':' + tipo, JSON.stringify(lugares)); } catch (e) {}
                return lugares;
            });
    }
    function pintar(tipo, lugares) {
        var mapa = window.TampuMapa;
        if (capa && mapa) { mapa.removeLayer(capa); capa = null; }
        if (!lugares.length) {
            lista.innerHTML = '<p class="texto-suave">No encontramos ' + NOMBRES[tipo] + ' registrado a menos de ' + RADIO + ' m. <a href="' + enlaceGoogle(tipo) + '" target="_blank" rel="noopener">Buscar en Google Maps</a></p>';
            return;
        }
        if (mapa && window.L) {
            capa = L.layerGroup(lugares.map(function (l) {
                return L.circleMarker([l.lat, l.lng], { radius: 7, color: '#fff', weight: 2, fillColor: '#b58a4a', fillOpacity: 1 })
                    .bindPopup('<b>' + esc(l.nombre) + '</b><br>' + Math.max(1, Math.round(l.m / 75)) + ' min caminando');
            })).addTo(mapa);
            var limites = L.latLngBounds(lugares.map(function (l) { return [l.lat, l.lng]; }).concat([[lat, lng]]));
            mapa.fitBounds(limites, { padding: [30, 30], maxZoom: 17 });
        }
        lista.innerHTML = '<ul>' + lugares.map(function (l, i) {
            return '<li><button type="button" data-i="' + i + '"><b>' + esc(l.nombre) + '</b><span>' + l.m + ' m · ' + Math.max(1, Math.round(l.m / 75)) + ' min a pie</span></button></li>';
        }).join('') + '</ul><p class="fuente-mapa">Datos de © OpenStreetMap. Puede faltar algún local: <a href="' + enlaceGoogle(tipo) + '" target="_blank" rel="noopener">ver también en Google Maps</a>.</p>';
        lista.querySelectorAll('button[data-i]').forEach(function (b) {
            b.addEventListener('click', function () {
                var l = lugares[b.dataset.i];
                if (mapa) { mapa.setView([l.lat, l.lng], 17); capa && capa.eachLayer(function (m) { var p = m.getLatLng(); if (p.lat === l.lat && p.lng === l.lng) m.openPopup(); }); }
            });
        });
    }
    caja.querySelectorAll('[data-servicio]').forEach(function (b) {
        b.addEventListener('click', function () {
            var tipo = b.dataset.servicio;
            caja.querySelectorAll('[data-servicio]').forEach(function (o) { o.classList.toggle('activo', o === b); o.setAttribute('aria-pressed', o === b); });
            lista.innerHTML = '<p class="texto-suave"><span class="girando"></span> Buscando ' + NOMBRES[tipo] + ' cerca…</p>';
            buscar(tipo).then(function (l) { pintar(tipo, l); }).catch(function () {
                lista.innerHTML = '<p class="texto-suave">No pudimos buscar ahora. <a href="' + enlaceGoogle(tipo) + '" target="_blank" rel="noopener">Ver ' + NOMBRES[tipo] + ' cerca en Google Maps</a></p>';
            });
        });
    });
})();
