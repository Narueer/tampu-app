// Botones "Activar avisos en este celular" ([data-activar-push]): pide permiso y guarda la suscripción.
(function () {
    'use strict';
    var clave = (document.querySelector('meta[name="tampu-vapid"]') || {}).content;
    var token = (document.querySelector('meta[name="csrf-token"]') || {}).content;
    var botones = document.querySelectorAll('[data-activar-push]');
    if (!botones.length) return;
    var soporta = clave && 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

    function bytes(base64) {
        var relleno = '='.repeat((4 - base64.length % 4) % 4);
        var crudo = atob((base64 + relleno).replace(/-/g, '+').replace(/_/g, '/'));
        return Uint8Array.from(crudo, function (c) { return c.charCodeAt(0); });
    }
    function enviar(url, datos) {
        return fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, Accept: 'application/json' }, body: JSON.stringify(datos) });
    }
    function pintar(estado) {
        botones.forEach(function (b) {
            b.hidden = false;
            b.disabled = estado === 'no-soporta' || estado === 'bloqueado';
            b.dataset.estado = estado;
            b.innerHTML = {
                'activo': '<i class="bi bi-bell-fill"></i> Avisos activos en este celular',
                'inactivo': '<i class="bi bi-bell"></i> Activar avisos en este celular',
                'bloqueado': '<i class="bi bi-bell-slash"></i> Avisos bloqueados en el navegador',
                'no-soporta': '<i class="bi bi-bell-slash"></i> Este navegador no permite avisos',
            }[estado];
        });
    }

    // sin claves VAPID en el servidor: solo avisos mientras TAMPU está abierto
    if (!clave && 'Notification' in window) {
        if (Notification.permission !== 'default') return;
        botones.forEach(function (b) {
            b.hidden = false;
            b.innerHTML = '<i class="bi bi-bell"></i> Activar avisos';
            b.addEventListener('click', function () { Notification.requestPermission().then(function () { b.hidden = true; }); });
        });
        return;
    }
    if (!soporta) { pintar('no-soporta'); return; }
    if (Notification.permission === 'denied') { pintar('bloqueado'); return; }

    navigator.serviceWorker.register('/sw.js').then(function () { return navigator.serviceWorker.ready; }).then(function (reg) {
        return reg.pushManager.getSubscription().then(function (s) {
            pintar(s ? 'activo' : 'inactivo');
            if (s) enviar('/push/suscribir', s.toJSON());   // por si cambió de cuenta
            botones.forEach(function (b) {
                b.addEventListener('click', function () {
                    if (b.dataset.estado === 'activo') {
                        reg.pushManager.getSubscription().then(function (actual) {
                            if (!actual) return pintar('inactivo');
                            enviar('/push/quitar', { endpoint: actual.endpoint });
                            actual.unsubscribe().then(function () { pintar('inactivo'); });
                        });
                        return;
                    }
                    Notification.requestPermission().then(function (permiso) {
                        if (permiso !== 'granted') return pintar(permiso === 'denied' ? 'bloqueado' : 'inactivo');
                        return reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: bytes(clave) }).then(function (nueva) {
                            return enviar('/push/suscribir', nueva.toJSON()).then(function () {
                                pintar('activo');
                                new Notification('TAMPU', { body: 'Listo: te avisaremos aquí de tus visitas, mensajes y pagos.', icon: '/img/icono-192.png' });
                            });
                        });
                    }).catch(function () { pintar('inactivo'); });
                });
            });
        });
    }).catch(function () { pintar('no-soporta'); });
})();
