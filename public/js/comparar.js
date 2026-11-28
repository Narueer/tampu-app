// "Comparar": el estudiante marca hasta 3 cuartos y una barra abajo le lleva a verlos lado a lado.
(function () {
    'use strict';
    var url = document.currentScript ? document.currentScript.dataset.url : '/habitaciones/comparar';
    var CLAVE = 'tampu-comparar';
    var MAX = 3;

    function leer() {
        try { return JSON.parse(localStorage.getItem(CLAVE) || '[]'); } catch (e) { return []; }
    }
    function guardar(lista) {
        try { localStorage.setItem(CLAVE, JSON.stringify(lista)); } catch (e) {}
        pintar();
    }

    var barra = document.createElement('div');
    barra.className = 'comparar-barra';
    barra.setAttribute('role', 'region');
    barra.setAttribute('aria-label', 'Cuartos para comparar');
    barra.hidden = true;
    document.body.appendChild(barra);

    function pintar() {
        var lista = leer();
        document.querySelectorAll('[data-comparar]').forEach(function (b) {
            var esta = lista.some(function (x) { return String(x.id) === b.dataset.comparar; });
            b.classList.toggle('marcado', esta);
            b.setAttribute('aria-pressed', esta ? 'true' : 'false');
            b.innerHTML = esta ? '<i class="bi bi-check2"></i> Para comparar' : '<i class="bi bi-layout-split"></i> Comparar';
        });
        // en la misma página de comparar no hace falta la barra
        // solo donde hay cuartos para elegir (y no en la misma página de comparar)
        barra.hidden = !lista.length || !document.querySelector('[data-comparar]') || /\/habitaciones\/comparar/.test(location.pathname);
        if (barra.hidden) return;
        var html = '<div class="cb-cuartos">';
        for (var i = 0; i < MAX; i++) {
            var x = lista[i];
            html += x
                ? '<div class="cb-cuarto"><img src="' + x.foto + '" alt=""><span></span><button type="button" data-quitar="' + x.id + '" aria-label="Quitar"><i class="bi bi-x"></i></button></div>'
                : '<div class="cb-cuarto vacio"><i class="bi bi-plus"></i><span>Agrega otro</span></div>';
        }
        html += '</div><div class="cb-acciones"><button type="button" class="btn-enlace" data-limpiar>Quitar todos</button>' +
            '<a class="btn" ' + (lista.length < 2 ? 'aria-disabled="true"' : '') + ' href="' + url + '?ids=' + lista.map(function (x) { return x.id; }).join(',') + '">' +
            (lista.length < 2 ? 'Elige al menos 2' : 'Comparar ' + lista.length + ' cuartos') + '</a></div>';
        barra.innerHTML = html;
        barra.querySelectorAll('.cb-cuarto span').forEach(function (s, i) { if (lista[i]) s.textContent = lista[i].titulo; });
    }

    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-comparar]');
        if (b) {
            var lista = leer();
            var i = lista.findIndex(function (x) { return String(x.id) === b.dataset.comparar; });
            if (i >= 0) lista.splice(i, 1);
            else {
                if (lista.length >= MAX) lista.shift();   // el más antiguo sale
                lista.push({ id: b.dataset.comparar, titulo: b.dataset.titulo, foto: b.dataset.foto });
            }
            guardar(lista);
            return;
        }
        var q = e.target.closest('[data-quitar]');
        if (q) { guardar(leer().filter(function (x) { return String(x.id) !== q.dataset.quitar; })); return; }
        if (e.target.closest('[data-limpiar]')) guardar([]);
        var a = e.target.closest('.comparar-barra a[aria-disabled]');
        if (a) e.preventDefault();
    });
    window.addEventListener('storage', function (e) { if (e.key === CLAVE) pintar(); });
    pintar();
})();
