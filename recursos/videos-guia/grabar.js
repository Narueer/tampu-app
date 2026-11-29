// Videos guía de TAMPU: la página usada de verdad (cursor, clics, texto que se escribe) con subtítulos.
// Los datos personales (nombres, correos, celulares, DNI y fotos de perfil) salen censurados.
//   node grabar.js [visitante,estudiante,arrendador,empleador,admin]
// Necesita la página corriendo en 127.0.0.1:8099 y nombres.json (lista de nombres a censurar).
const { chromium } = require('playwright');
const fs = require('fs');
const BASE = 'http://127.0.0.1:8099';
const SALIDA = '/home/claude/vguia/';
const NOMBRES = JSON.parse(fs.readFileSync(process.env.NOMBRES || '/tmp/nombres.json', 'utf8'));

const { rutas, escenario } = require('./comun');

// ---------------- acciones ----------------
const pausa = (p, ms) => p.waitForTimeout(ms);
async function sub(p, texto, ms = 0) { await p.evaluate((t) => window.__sub(t), texto); if (ms) await pausa(p, ms); }
async function ir(p, url, texto, ms = 3200) {
  await p.goto(BASE + url, { waitUntil: 'networkidle' }).catch(() => {});
  await pausa(p, 500);
  if (texto) await sub(p, texto, ms);
}
async function apuntar(p, sel, clic = false) {
  const el = p.locator(sel).first();
  if (!(await el.count())) { console.log('   (no está:', sel, ')'); return null; }
  await el.evaluate((e) => e.scrollIntoView({ block: 'center', behavior: 'smooth' }));
  await pausa(p, 700);
  const b = await el.boundingBox(); if (!b) return null;
  await p.evaluate(([x, y, c]) => window.__mover(x, y, c), [b.x + b.width / 2, b.y + b.height / 2, clic]);
  await pausa(p, 850);
  return el;
}
async function clic(p, sel, texto, ms = 2600) {
  if (texto) await sub(p, texto);
  const el = await apuntar(p, sel, true); if (!el) return;
  await Promise.all([p.waitForLoadState('networkidle').catch(() => {}), el.click().catch(() => {})]);
  await pausa(p, 600);
  if (texto) await sub(p, texto, ms);
}
async function escribir(p, sel, valor, texto) {
  if (texto) await sub(p, texto);
  const el = await apuntar(p, sel, true); if (!el) return;
  await el.click(); await el.fill('');
  await el.pressSequentially(String(valor), { delay: 95 });
  await pausa(p, 700);
}
async function elegir(p, sel, valor, texto) {
  if (texto) await sub(p, texto);
  const el = await apuntar(p, sel, true); if (!el) return;
  await el.selectOption({ label: valor }).catch(() => el.selectOption(valor));
  await pausa(p, 900);
}
async function mirar(p, sel, texto, ms = 3400) {
  if (texto) await sub(p, texto);
  await apuntar(p, sel);
  await pausa(p, ms);
}
async function bajar(p, px, ms = 1400) {
  await p.evaluate((y) => window.scrollBy({ top: y, behavior: 'smooth' }), px);
  await pausa(p, ms);
}

// ---------------- guiones por rol ----------------
const GUIONES = {
  visitante: { cuenta: null, pasos: async (p) => {
    await ir(p, '/', '<b>TAMPU</b>: cuartos verificados y trabajos que encajan con tus clases, para quien llega a Cusco.', 3600);
    await p.evaluate(() => document.getElementById('armarCuarto')?.scrollIntoView());
    await sub(p, 'Baja y mira cómo se <b>arma tu cuarto</b> paso a paso.');
    for (let i = 0; i < 9; i++) await bajar(p, 330, 900);
    await pausa(p, 1200);
    await ir(p, '/habitaciones', 'En <b>Habitaciones</b> filtras por distrito, precio y tipo de cuarto.', 2400);
    await elegir(p, '#distrito', 'Wanchaq', 'Elige el <b>distrito</b>…');
    await escribir(p, '#precioMax', 450, '…y cuánto puedes pagar como <b>máximo</b>.');
    await clic(p, '.filtros button[type=submit]', 'Toca <b>Filtrar</b>: solo ves lo que te sirve.', 2600);
    await clic(p, '.tarjeta a.btn', 'Cada cuarto tiene fotos, ubicación, reseñas y el sello de los que ya lo visitaron.', 3000);
    await mirar(p, '.alrededor', 'Mira qué hay cerca: <b>paradero</b>, comisaría y centro de salud.', 3200);
    await mirar(p, '.lineas-bus', 'Y qué <b>buses</b> te llevan a tu universidad.', 3400);
    await ir(p, '/me-alcanza', '¿No sabes si te alcanza? Arma tu <b>presupuesto</b> en un minuto.', 2400);
    await escribir(p, '#pIngreso', 1100, 'Pon cuánto recibes al mes…');
    await clic(p, '.presu-sugeridos button', 'Agrega los gastos que sueles olvidar…', 1200);
    await mirar(p, '#pGrande', '…y TAMPU te dice <b>hasta cuánto puedes pagar de cuarto</b>.', 3600);
    await clic(p, '#pVerCuartos', 'Con un toque ves <b>solo los cuartos que entran</b> en tu presupuesto.', 3400);
    await sub(p, 'Crea tu cuenta gratis y empieza. <b>¡Bienvenido a Cusco!</b>', 3000);
  } },
  estudiante: { cuenta: 'luis@tampu.pe:123456', pasos: async (p) => {
    await ir(p, '/estudiante', 'Este es <b>tu panel</b>: tus visitas, favoritos y tu horario de clases.', 3400);
    await mirar(p, 'table.horario', 'Marca los turnos en los que <b>tienes clases</b>…', 1600);
    for (const sel of ['table.horario input[type=checkbox] >> nth=0', 'table.horario input[type=checkbox] >> nth=4']) {
      const el = await apuntar(p, sel, true); if (el) { await el.click().catch(() => {}); await pausa(p, 500); await el.click().catch(() => {}); }
    }
    await sub(p, '…y TAMPU te muestra solo los trabajos que <b>no chocan</b> con ellas.', 2000);
    await ir(p, '/trabajos?compatible=1', 'Trabajos <b>compatibles con tu horario</b>: por horas, fines de semana o prácticas.', 3200);
    await clic(p, 'a.ver-mas, a.tarjeta-trabajo', 'Abre una oferta, revisa el horario y el pago, y <b>postula</b> con un mensaje corto.', 3400);
    await ir(p, '/habitaciones', 'Cuando ves un cuarto que te gusta, pide la <b>visita</b> antes de pagar nada.', 2400);
    await clic(p, '.tarjeta a.btn', null, 1000);
    await mirar(p, '#reservar', 'Elige el día y escríbele al arrendador. Cuando acepte, verás su celular.', 3600);
    await ir(p, '/mensajes', 'En <b>Mensajes</b> conversas sin dar tu número…', 1800);
    await clic(p, '.chat-item', '…y con las <b>respuestas rápidas</b> preguntas lo importante con un toque.', 1200);
    await mirar(p, '.chat-rapidos', null, 2600);
    await clic(p, '#btnAsistente', '¿Dudas? Pregúntale a <b>Tampu</b>, el asistente.', 800);
    await escribir(p, '#asistenteTexto', 'cuarto en Wanchaq hasta 400');
    await p.keyboard.press('Enter');
    await sub(p, 'Te responde al instante con cuartos y trabajos reales.', 4200);
  } },
  arrendador: { cuenta: 'rosa@tampu.pe:123456', pasos: async (p) => {
    await ir(p, '/arrendador/habitaciones', 'Tu panel de <b>arrendador</b>: tus cuartos publicados y sus visitas.', 3400);
    await clic(p, 'a[href$="/arrendador/habitaciones/create"], a[href*="habitaciones/crear"]', 'Publicar un cuarto es <b>gratis</b>.', 1400);
    await escribir(p, '#titulo', 'Cuarto con baño propio cerca de la UNSAAC', 'Pon un título claro…');
    await mirar(p, 'input[name=precio], #precio', '…el precio, qué incluye (agua, luz, wifi) y las fotos.', 2800);
    await mirar(p, '#mapaForm, .mapa, #mapa', 'Marca la ubicación: los estudiantes ven a cuántos minutos queda su universidad.', 3200);
    await ir(p, '/arrendador/solicitudes', 'En <b>Solicitudes</b> aceptas o rechazas las visitas.', 3600);
    await mirar(p, 'table, .tarjetas, .vacio', 'Si aceptas, el estudiante ve tu celular y recibe un aviso por correo.', 3400);
    await ir(p, '/mensajes', 'Y conversas con ellos desde <b>Mensajes</b>, con respuestas rápidas.', 2000);
    await clic(p, '.chat-item', null, 1400);
    await mirar(p, '.chat-rapidos', null, 2400);
  } },
  empleador: { cuenta: 'wayra@tampu.pe:123456', pasos: async (p) => {
    await ir(p, '/empleador/trabajos', 'Tu panel de <b>empleador</b>: tus ofertas y cuántos postularon.', 3400);
    await clic(p, 'a[href$="/empleador/trabajos/create"], a[href*="trabajos/crear"]', 'Publica una oferta <b>gratis</b>.', 1400);
    await escribir(p, '#titulo', 'Mozo/a fines de semana', 'Escribe el puesto…');
    await mirar(p, 'table.horario, .horario', '…y marca los <b>turnos</b>: los estudiantes con clases a esa hora no la verán como compatible.', 3600);
    await ir(p, '/empleador/postulaciones', 'En <b>Postulaciones</b> ves quién se interesó.', 3200);
    await mirar(p, 'table, .tarjetas, .vacio', 'Acepta o rechaza; el estudiante recibe el aviso al momento.', 3600);
  } },
  admin: { cuenta: 'admin@tampu.pe:admin123', pasos: async (p) => {
    await ir(p, '/admin', 'Panel del <b>administrador</b>: cómo va TAMPU de un vistazo.', 3600);
    await bajar(p, 420, 2200);
    await ir(p, '/admin/usuarios', 'En <b>Usuarios</b> revisas cuentas y documentos.', 2000);
    await escribir(p, 'input[name=buscar]', 'Cusco', 'Busca por nombre, correo, DNI o ciudad…');
    await p.keyboard.press('Enter'); await p.waitForLoadState('networkidle').catch(() => {});
    await sub(p, '…y filtra por fechas, estado o tipo de cuenta.', 3000);
    await ir(p, '/admin/reportes', 'En <b>Reportes</b> llegan los avisos de cuartos o fotos falsas.', 3400);
    await ir(p, '/admin/seguridad', 'Y en <b>Seguridad</b> ves los inicios de sesión y los intentos sospechosos.', 3800);
  } },
  // ---------------- funciones nuevas (videos cortos, uno por tema) ----------------
  planificador: { cuenta: 'luis@tampu.pe:123456', pasos: async (p) => {
    await ir(p, '/calendario', 'Tu <b>Planificador</b>: tus clases, turnos de trabajo y visitas ya aparecen solos.', 3400);
    await mirar(p, '.plan-rapidos', 'Agrega <b>exámenes, entregas, pagos</b> y horas de estudio con un toque.', 2400);
    await clic(p, '[data-nuevo=examen]', null, 1400);
    await escribir(p, '#aTitulo', 'Parcial de Estadística', 'Ponle un nombre…');
    await p.evaluate(() => { const d = new Date(); d.setDate(d.getDate() + 2); document.getElementById('aFecha').value = d.toISOString().slice(0, 10); });
    await sub(p, '…el día y la hora.', 1200);
    await sub(p, 'Guárdalo: te avisaremos <b>un día antes</b> por la campanita y el correo.');
    await apuntar(p, '#aGuardar', true);
    await p.evaluate(() => document.getElementById('formActividad').requestSubmit());
    await pausa(p, 2800);
    await mirar(p, '#planLista', 'En <b>Lo que viene</b> ves tus próximos 14 días.', 2600);
    await clic(p, 'button.plan-check', 'Marca con el check lo que ya hiciste.', 2200);
    await clic(p, '#btnArmar', '<b>Armar mi semana</b>: ponemos bloques de estudio en tus turnos libres.', 3400);
    await mirar(p, '#calendario', 'Los turnos con <b>rayitas</b> son tus horas libres. Si algo cambia, arrástralo a otro día.', 3600);
    await mirar(p, '.plan-exportar', 'Y con <b>Llevar a mi celular</b> lo pasas a Google Calendar.', 3000);
    await sub(p, 'Cada <b>domingo</b> te llega el plan de tu semana. ¡A organizarse!', 3000);
  } },
  comparar: { cuenta: 'luis@tampu.pe:123456', pasos: async (p) => {
    await ir(p, '/habitaciones?distrito=Wanchaq', '¿Buscas cuarto en Wanchaq? Filtra por distrito, precio y tipo.', 3000);
    await mirar(p, '.alerta-busqueda', 'Si no hay lo que quieres, toca <b>Avisarme de cuartos así</b>…', 2200);
    await clic(p, '.alerta-busqueda button', '…y te escribimos apenas publiquen uno con esos filtros.', 2600);
    await ir(p, '/habitaciones', 'Para decidir mejor, <b>compara</b> 2 o 3 cuartos.', 2200);
    for (const n of [0, 1, 2]) { const el = await apuntar(p, `[data-comparar] >> nth=${n}`, true); if (el) { await el.click().catch(() => {}); await pausa(p, 700); } }
    await mirar(p, '.comparar-barra', 'Abajo aparece una barra con los que elegiste.', 2400);
    await clic(p, '.comparar-barra a.btn', 'Tócala y los ves <b>lado a lado</b>.', 2600);
    await bajar(p, 380, 2600);
    await sub(p, 'Precio, tamaño, garantía, reseñas… lo <b>mejor de cada fila</b> sale en verde.', 2600);
    await bajar(p, 460, 2800);
    await sub(p, 'Y cuántos <b>minutos</b> demoras a tu universidad desde cada uno.', 3000);
  } },
  roomies: { cuenta: 'luis@tampu.pe:123456', pasos: async (p) => {
    await ir(p, '/roomies', 'Compartir sale más barato: en <b>Roomies</b> encuentras con quién vivir.', 3400);
    await mirar(p, '.roomie-afinidad', 'El <b>% de afinidad</b> te dice qué tanto coinciden: universidad, zona, presupuesto…', 3200);
    await mirar(p, '.roomie-estilo', '…y lo que tienen en común para convivir sale en <b>verde</b>.', 3000);
    await clic(p, 'a[href$="/roomies/mi-perfil"]', 'En tu perfil cuentas qué buscas y cómo eres.', 2400);
    await mirar(p, '.roomie-opciones', null, 1600);
    await bajar(p, 420, 2400);
    await ir(p, '/roomies', null, 800);
    await clic(p, '.roomie-accion button', 'Toca <b>Escribirle</b> y conversan por el chat, sin dar tu número.', 3200);
    await sub(p, 'Consejo: conózcanse en un lugar público y visiten juntos el cuarto.', 3000);
  } },
  recibos: { cuenta: 'rosa@tampu.pe:123456', pasos: async (p) => {
    await ir(p, '/arrendador/recibos', 'En <b>Inquilinos y recibos</b> están los estudiantes cuya visita aceptaste.', 3200);
    await clic(p, '.registrar-pago summary', 'Cuando te pagan, toca <b>Registrar pago</b>.', 1600);
    await escribir(p, '.registrar-pago[open] input[name=monto]', 380, 'Pon el monto, la fecha y cómo te pagaron…');
    await clic(p, '.registrar-pago[open] button', '…y el estudiante recibe al instante su <b>recibo en PDF con QR</b>.', 3000);
    await mirar(p, '.tabla', 'Aquí quedan todos tus recibos. Si te equivocas, lo anulas.', 2800);
    await clic(p, '.inquilino-acciones a.btn-borde', 'Con <b>Contrato</b> arman un contrato modelo para imprimir y firmar.', 2600);
    await bajar(p, 360, 2600);
    await ir(p, '/arrendador/estadisticas', 'Y en <b>Estadísticas</b> ves cuántos vieron, guardaron y pidieron visita a cada cuarto.', 3400);
    await mirar(p, '.est-grafico', 'Las vistas de cada día de los últimos 30 días.', 2800);
    await mirar(p, '.est-consejos', 'Con <b>consejos</b> para alquilar más rápido.', 3000);
  } },
};

(async () => {
  const b = await chromium.launch({ args: ['--use-gl=angle', '--use-angle=swiftshader', '--enable-unsafe-swiftshader'] });
  for (const rol of (process.argv[2] || Object.keys(GUIONES).join(',')).split(',')) {
    const g = GUIONES[rol];
    const base = await b.newContext({ viewport: { width: 1280, height: 720 } }); await rutas(base);
    if (g.cuenta) {
      const p = await base.newPage(); const [m, pw] = g.cuenta.split(':');
      await p.goto(BASE + '/login'); await p.fill('input[name=email]', m); await p.fill('input[name=password]', pw);
      await Promise.all([p.waitForNavigation(), p.click('form button[type=submit]')]); await p.close();
    }
    const estado = await base.storageState(); await base.close();
    fs.mkdirSync(SALIDA + 'crudo/' + rol, { recursive: true });
    const c = await b.newContext({ viewport: { width: 1280, height: 720 }, storageState: estado, recordVideo: { dir: SALIDA + 'crudo/' + rol, size: { width: 1280, height: 720 } } });
    await rutas(c);
    await c.addInitScript(escenario, NOMBRES);
    await c.addInitScript(() => { try { localStorage.setItem('guia.voz', '0'); Object.keys(localStorage).forEach(() => {}); } catch (e) {} });
    // la guía automática no aparece en los videos
    await c.addInitScript(() => { try { for (const r of ['estudiante.panel', 'arrendador.habitaciones.index', 'empleador.trabajos.index', 'admin.panel', 'inicio'])
      for (const x of ['estudiante', 'arrendador', 'empleador', 'admin', 'visita']) localStorage.setItem('guia.' + r + '.' + x, 'visto'); } catch (e) {} });
    const p = await c.newPage();
    await g.pasos(p);
    await pausa(p, 1000);
    const v = p.video(); await p.close(); await c.close();
    fs.renameSync(await v.path(), SALIDA + rol + '.webm');
    console.log(rol, 'grabado');
  }
  await b.close();
})();
