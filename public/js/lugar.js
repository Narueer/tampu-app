// Selector de lugares que se desliza: en vez de escribir, se busca o se elige de una lista.
//  - <input data-lugar>        -> departamento › provincia › distrito de todo el Perú (o "otro país")
//  - <select data-buscable>    -> cualquier lista (por ejemplo, los distritos del Cusco) con buscador
(function () {
    'use strict';

    var DATOS_URL = (document.querySelector('meta[name="tampu-base"]') || {}).content || '';
    var datos = null;
    var cargando = null;

    function cargar() {
        if (datos) return Promise.resolve(datos);
        if (!cargando) {
            cargando = fetch(DATOS_URL + '/data/ubigeo-peru.json').then(function (r) { return r.json(); }).then(function (d) {
                // los departamentos del sur primero: de ahí viene la mayoría de estudiantes del Cusco
                var primero = ['Cusco', 'Apurímac', 'Puno', 'Arequipa', 'Madre de Dios'];
                d.sort(function (a, b) {
                    var x = primero.indexOf(a[0]), y = primero.indexOf(b[0]);
                    if (x === -1 && y === -1) return a[0].localeCompare(b[0], 'es');
                    if (x === -1) return 1;
                    if (y === -1) return -1;
                    return x - y;
                });
                datos = d;
                return d;
            });
        }
        return cargando;
    }

    function normal(t) {
        return (t || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').trim();
    }
    function esc(t) {
        return String(t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; });
    }

    // ------------------------------------------------------------------ el panel (uno solo para toda la página)
    var panel, lista, buscador, migas, titulo, pie, alElegir, niveles, opcionesPlanas, enfoqueAnterior;

    function crearPanel() {
        if (panel) return;
        panel = document.createElement('div');
        panel.className = 'lugar-panel';
        panel.hidden = true;
        panel.innerHTML =
            '<div class="lugar-fondo" data-cerrar></div>' +
            '<div class="lugar-hoja" role="dialog" aria-modal="true" aria-labelledby="lugarTitulo">' +
            '  <div class="lugar-agarre" aria-hidden="true"></div>' +
            '  <div class="lugar-cabecera">' +
            '    <button type="button" class="lugar-atras" aria-label="Atrás"><i class="bi bi-chevron-left"></i></button>' +
            '    <h2 id="lugarTitulo"></h2>' +
            '    <button type="button" class="lugar-cerrar" data-cerrar aria-label="Cerrar"><i class="bi bi-x-lg"></i></button>' +
            '  </div>' +
            '  <div class="lugar-busca"><i class="bi bi-search"></i><input type="search" autocomplete="off" spellcheck="false" aria-label="Buscar"></div>' +
            '  <div class="lugar-migas"></div>' +
            '  <div class="lugar-lista" role="listbox" tabindex="-1"></div>' +
            '  <div class="lugar-pie"></div>' +
            '</div>';
        document.body.appendChild(panel);
        lista = panel.querySelector('.lugar-lista');
        buscador = panel.querySelector('.lugar-busca input');
        migas = panel.querySelector('.lugar-migas');
        titulo = panel.querySelector('h2');
        pie = panel.querySelector('.lugar-pie');

        panel.addEventListener('click', function (e) {
            if (e.target.closest('[data-cerrar]')) cerrar();
        });
        panel.querySelector('.lugar-atras').addEventListener('click', function () { if (niveles) niveles.atras(); });
        buscador.addEventListener('input', function () { if (niveles) niveles.buscar(buscador.value); });
        panel.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { e.preventDefault(); cerrar(); return; }
            var items = [].slice.call(lista.querySelectorAll('.lugar-item'));
            var i = items.indexOf(document.activeElement);
            if (e.key === 'ArrowDown') { e.preventDefault(); (items[i + 1] || items[0]).focus(); }
            if (e.key === 'ArrowUp') { e.preventDefault(); if (i <= 0) buscador.focus(); else items[i - 1].focus(); }
            if (e.key === 'Enter' && document.activeElement === buscador && items[0]) { e.preventDefault(); items[0].click(); }
        });
        // deslizar hacia abajo para cerrar (celular)
        var hoja = panel.querySelector('.lugar-hoja'), y0 = null;
        panel.querySelector('.lugar-agarre').addEventListener('touchstart', function (e) { y0 = e.touches[0].clientY; }, { passive: true });
        panel.querySelector('.lugar-agarre').addEventListener('touchmove', function (e) {
            if (y0 === null) return;
            var dy = Math.max(0, e.touches[0].clientY - y0);
            hoja.style.transform = 'translateY(' + dy + 'px)';
        }, { passive: true });
        panel.querySelector('.lugar-agarre').addEventListener('touchend', function (e) {
            var dy = e.changedTouches[0].clientY - (y0 || 0);
            hoja.style.transform = '';
            y0 = null;
            if (dy > 90) cerrar();
        });
    }

    function abrir(config) {
        crearPanel();
        enfoqueAnterior = document.activeElement;
        niveles = config;
        alElegir = config.elegir;
        titulo.textContent = config.titulo;
        buscador.placeholder = config.ayuda;
        buscador.value = '';
        pie.innerHTML = '';
        if (config.pie) pie.appendChild(config.pie);
        pie.hidden = !config.pie;
        panel.hidden = false;
        document.documentElement.classList.add('lugar-abierto');
        requestAnimationFrame(function () { panel.classList.add('visible'); });
        config.inicio();
        setTimeout(function () { if (window.innerWidth > 700) buscador.focus(); else lista.focus(); }, 60);
    }

    function cerrar() {
        if (!panel || panel.hidden) return;
        panel.classList.remove('visible');
        document.documentElement.classList.remove('lugar-abierto');
        setTimeout(function () { panel.hidden = true; }, 260);
        if (enfoqueAnterior && enfoqueAnterior.focus) enfoqueAnterior.focus();
    }

    // pinta una lista; direccion: 1 = entra (desliza a la izquierda), -1 = vuelve
    function pintar(items, direccion, vacio) {
        lista.classList.remove('entra', 'vuelve');
        void lista.offsetWidth;
        if (direccion) lista.classList.add(direccion > 0 ? 'entra' : 'vuelve');
        if (!items.length) {
            lista.innerHTML = '<p class="lugar-vacio"><i class="bi bi-search"></i> ' + (vacio || 'No encontramos ese lugar. Revisa cómo está escrito.') + '</p>';
            return;
        }
        lista.innerHTML = '';
        var grupo = null;
        items.forEach(function (it) {
            if (it.grupo && it.grupo !== grupo) {
                grupo = it.grupo;
                var g = document.createElement('div');
                g.className = 'lugar-grupo';
                g.textContent = grupo;
                lista.appendChild(g);
            }
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'lugar-item' + (it.elegido ? ' elegido' : '');
            b.setAttribute('role', 'option');
            b.innerHTML = '<span class="lugar-icono"><i class="bi ' + (it.icono || 'bi-geo-alt') + '"></i></span>' +
                '<span class="lugar-texto"><b>' + esc(it.texto) + '</b>' + (it.sub ? '<small>' + esc(it.sub) + '</small>' : '') + '</span>' +
                (it.flecha ? '<i class="bi bi-chevron-right lugar-flecha"></i>' : (it.elegido ? '<i class="bi bi-check2 lugar-flecha"></i>' : ''));
            b.addEventListener('click', it.accion);
            lista.appendChild(b);
        });
        lista.scrollTop = 0;
    }

    function ponerMigas(partes) {
        migas.innerHTML = '';
        migas.hidden = !partes.length;
        partes.forEach(function (p, i) {
            if (i) migas.insertAdjacentHTML('beforeend', '<i class="bi bi-chevron-right"></i>');
            var b = document.createElement('button');
            b.type = 'button';
            b.textContent = p.texto;
            b.addEventListener('click', p.accion);
            migas.appendChild(b);
        });
        panel.querySelector('.lugar-atras').style.visibility = partes.length > 1 ? 'visible' : 'hidden';
    }

    // ------------------------------------------------------------------ 1. departamento › provincia › distrito
    function selectorPeru(campo) {
        var actual = campo.value;
        var disparador = crearDisparador(campo, 'Elige tu distrito', 'bi-geo-alt');

        function elegir(texto) {
            campo.value = texto;
            campo.dispatchEvent(new Event('change', { bubbles: true }));
            actualizar();
            cerrar();
        }
        function actualizar() {
            disparador.pintar(campo.value);
        }
        actualizar();

        disparador.boton.addEventListener('click', function () {
            var pieOtro = document.createElement('div');
            pieOtro.className = 'lugar-otro';
            pieOtro.innerHTML = '<button type="button" class="btn-enlace"><i class="bi bi-globe-americas"></i> Soy de otro país</button>' +
                '<form class="lugar-otro-form" hidden><input maxlength="60" placeholder="Ej: La Paz, Bolivia" aria-label="Ciudad y país"><button class="btn btn-chico">Listo</button></form>';
            pieOtro.querySelector('button').addEventListener('click', function () {
                pieOtro.querySelector('form').hidden = false;
                pieOtro.querySelector('button').hidden = true;
                pieOtro.querySelector('input').focus();
            });
            pieOtro.querySelector('form').addEventListener('submit', function (e) {
                e.preventDefault();
                var v = pieOtro.querySelector('input').value.trim();
                if (v) elegir(v.slice(0, 60));
            });

            var estado = { dep: null, prov: null };
            var config = {
                titulo: campo.dataset.titulo || '¿De dónde vienes?',
                ayuda: 'Busca tu distrito, provincia o región…',
                pie: pieOtro,
                elegir: elegir,
                inicio: function () {
                    lista.innerHTML = '<p class="lugar-vacio"><span class="spinner-border spinner-border-sm"></span> Cargando lugares del Perú…</p>';
                    cargar().then(function () {
                        // si ya había algo elegido, se abre en su provincia
                        var partes = (actual || '').split(',').map(function (x) { return x.trim(); });
                        var dep = partes.length === 3 && datos.find(function (d) { return d[0] === partes[2]; });
                        var prov = dep && dep[1].find(function (p) { return p[0] === partes[1]; });
                        if (dep && prov) { verDistritos(dep, prov, 0); } else { verDepartamentos(0); }
                    });
                },
                atras: function () {
                    if (estado.prov) verProvincias(estado.dep, -1);
                    else if (estado.dep) verDepartamentos(-1);
                },
                buscar: function (q) {
                    if (!datos) return;
                    var n = normal(q);
                    if (!n) {
                        if (estado.prov) verDistritos(estado.dep, estado.prov, 0);
                        else if (estado.dep) verProvincias(estado.dep, 0);
                        else verDepartamentos(0);
                        return;
                    }
                    var res = [];
                    datos.forEach(function (d) {
                        if (normal(d[0]).indexOf(n) === 0) res.push({ p: 3, texto: d[0], sub: 'Región · ' + d[1].length + ' provincias', icono: 'bi-map', flecha: true, accion: function () { buscador.value = ''; verProvincias(d, 1); } });
                        d[1].forEach(function (p) {
                            if (normal(p[0]).indexOf(n) !== -1) res.push({ p: normal(p[0]).indexOf(n) === 0 ? 2 : 4, texto: p[0], sub: 'Provincia de ' + d[0], icono: 'bi-signpost-split', flecha: true, accion: function () { buscador.value = ''; verDistritos(d, p, 1); } });
                            p[1].forEach(function (z) {
                                var nz = normal(z);
                                if (nz.indexOf(n) !== -1) {
                                    var valor = z + ', ' + p[0] + ', ' + d[0];
                                    res.push({ p: nz === n ? 0 : (nz.indexOf(n) === 0 ? 1 : 5), texto: z, sub: p[0] + ', ' + d[0], elegido: valor === campo.value, accion: function () { elegir(valor); } });
                                }
                            });
                        });
                    });
                    res.sort(function (a, b) { return a.p - b.p || a.texto.localeCompare(b.texto, 'es'); });
                    ponerMigas([]);
                    pintar(res.slice(0, 60), 0);
                },
            };

            function verDepartamentos(dir) {
                estado.dep = null; estado.prov = null;
                ponerMigas([{ texto: 'Perú', accion: function () { verDepartamentos(-1); } }]);
                pintar(datos.map(function (d, i) {
                    return { grupo: i < 5 ? 'Más cerca del Cusco' : 'Todas las regiones', texto: d[0], sub: d[1].length + ' provincias', icono: 'bi-map', flecha: true, accion: function () { verProvincias(d, 1); } };
                }), dir);
            }
            function verProvincias(d, dir) {
                estado.dep = d; estado.prov = null;
                ponerMigas([{ texto: 'Perú', accion: function () { verDepartamentos(-1); } }, { texto: d[0], accion: function () { verProvincias(d, 0); } }]);
                pintar(d[1].map(function (p) {
                    return { texto: p[0], sub: p[1].length + (p[1].length === 1 ? ' distrito' : ' distritos'), icono: 'bi-signpost-split', flecha: true, accion: function () { verDistritos(d, p, 1); } };
                }), dir);
            }
            function verDistritos(d, p, dir) {
                estado.dep = d; estado.prov = p;
                ponerMigas([
                    { texto: 'Perú', accion: function () { verDepartamentos(-1); } },
                    { texto: d[0], accion: function () { verProvincias(d, -1); } },
                    { texto: p[0], accion: function () {} },
                ]);
                pintar(p[1].map(function (z) {
                    var valor = z + ', ' + p[0] + ', ' + d[0];
                    return { texto: z, sub: '', elegido: valor === campo.value, accion: function () { elegir(valor); } };
                }), dir);
            }

            abrir(config);
        });
    }

    // ------------------------------------------------------------------ 2. cualquier <select> con buscador
    function selectBuscable(select) {
        var disparador = crearDisparador(select, select.dataset.vacio || 'Elegir', select.dataset.icono || 'bi-geo-alt');
        function textoActual() {
            var o = select.options[select.selectedIndex];
            return o ? o.text : '';
        }
        function actualizar() { disparador.pintar(textoActual()); }
        actualizar();
        select.addEventListener('change', actualizar);

        disparador.boton.addEventListener('click', function () {
            var opciones = [].slice.call(select.options);
            function items(filtro) {
                var n = normal(filtro);
                return opciones.filter(function (o) { return !n || normal(o.text).indexOf(n) !== -1; }).map(function (o) {
                    return {
                        texto: o.text, sub: o.dataset.sub || '', icono: o.value === '' ? 'bi-grid' : (select.dataset.icono || 'bi-geo-alt'),
                        elegido: o.selected, accion: function () {
                            select.value = o.value;
                            select.dispatchEvent(new Event('change', { bubbles: true }));
                            cerrar();
                        },
                    };
                });
            }
            abrir({
                titulo: select.dataset.titulo || (document.querySelector('label[for="' + select.id + '"]') || {}).textContent || 'Elegir',
                ayuda: 'Buscar…',
                pie: null,
                inicio: function () { ponerMigas([]); pintar(items(''), 0); },
                atras: function () {},
                buscar: function (q) { pintar(items(q), 0); },
            });
        });
    }

    // botón que reemplaza visualmente al campo (el campo real sigue en el formulario)
    function crearDisparador(campo, vacio, icono) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'lugar-disparador';
        b.setAttribute('aria-haspopup', 'dialog');
        if (campo.id) {
            b.id = campo.id + '_elegir';
            var etiqueta = document.querySelector('label[for="' + campo.id + '"]');
            if (etiqueta) etiqueta.setAttribute('for', b.id);
        }
        campo.classList.add('lugar-oculto');
        campo.setAttribute('tabindex', '-1');
        campo.setAttribute('aria-hidden', 'true');
        campo.insertAdjacentElement('afterend', b);
        // si el formulario exige el campo y está vacío, se avisa en el botón
        campo.addEventListener('invalid', function () { b.classList.add('invalido'); b.focus(); });
        return {
            boton: b,
            pintar: function (valor) {
                b.classList.remove('invalido');
                var partes = (valor || '').split(',');
                b.innerHTML = '<i class="bi ' + icono + '"></i><span class="lugar-valor ' + (valor ? '' : 'vacio') + '">' +
                    (valor ? '<b>' + esc(partes[0].trim()) + '</b>' + (partes.length > 1 ? '<small>' + esc(partes.slice(1).join(',').trim()) + '</small>' : '') : esc(vacio)) +
                    '</span><i class="bi bi-chevron-down lugar-chevron"></i>';
            },
        };
    }

    document.querySelectorAll('input[data-lugar]').forEach(selectorPeru);
    document.querySelectorAll('select[data-buscable]').forEach(selectBuscable);
})();
