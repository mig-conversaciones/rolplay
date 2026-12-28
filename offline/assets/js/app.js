(function () {
  'use strict';

  var CLAVE = 'rolplay-offline-v2';
  var principal = document.getElementById('contenido');
  var dialogo = document.getElementById('dialogo');
  var guardable = true;
  var datos = leer();

  /* Datos en el dispositivo */
  function vacios() { return { progreso: {}, partidas: 0, mejor: 0, partida: null, ultima: null }; }

  function leer() {
    try {
      var guardado = JSON.parse(localStorage.getItem(CLAVE) || 'null');
      localStorage.setItem(CLAVE + '-prueba', '1');
      localStorage.removeItem(CLAVE + '-prueba');
      var resultado = Object.assign(vacios(), guardado);
      // Una versión nueva puede haber cambiado los casos: se descarta lo que ya no exista.
      Object.keys(resultado.progreso).forEach(function (id) { if (!RP.casos[id]) delete resultado.progreso[id]; });
      ['partida', 'ultima'].forEach(function (clave) {
        if (resultado[clave] && !resultado[clave].ids.every(function (id) { return RP.casos[id]; })) resultado[clave] = null;
      });
      return resultado;
    } catch (error) {
      guardable = false;
      return vacios();
    }
  }

  function guardar() {
    if (!guardable) return;
    try { localStorage.setItem(CLAVE, JSON.stringify(datos)); } catch (error) { guardable = false; }
  }

  /* Construcción de la página */
  function el(nombre, atributos) {
    var nodo = document.createElement(nombre);
    Object.keys(atributos || {}).forEach(function (clave) {
      var valor = atributos[clave];
      if (valor === null || valor === undefined || valor === false) return;
      if (clave === 'onclick') nodo.addEventListener('click', valor);
      else if (clave === 'class') nodo.className = valor;
      else nodo.setAttribute(clave, valor === true ? '' : valor);
    });
    Array.prototype.slice.call(arguments, 2).flat(2).forEach(function (hijo) {
      if (hijo !== null && hijo !== undefined && hijo !== false) nodo.append(hijo);
    });
    return nodo;
  }

  function icono(nombre) {
    var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('class', 'icon');
    svg.setAttribute('aria-hidden', 'true');
    var uso = document.createElementNS('http://www.w3.org/2000/svg', 'use');
    uso.setAttribute('href', '#icono-' + nombre);
    svg.append(uso);
    return svg;
  }

  function medidor(valor, tono, etiqueta) {
    return el('progress', { class: 'meter' + (tono ? ' ' + tono : ''), max: 100, value: valor, 'aria-label': etiqueta });
  }

  function mostrar(titulo, sector, contenido) {
    document.title = titulo + ' | RolPlay EDU';
    principal.dataset.sector = sector || '';
    document.getElementById('volver').hidden = !sector;
    principal.replaceChildren.apply(principal, contenido.flat().filter(Boolean));
    window.scrollTo(0, 0);
    var encabezado = principal.querySelector('h1');
    encabezado.tabIndex = -1;
    encabezado.focus({ preventScroll: true });
  }

  function preguntar(opciones) {
    document.getElementById('dialogo-titulo').textContent = opciones.titulo;
    document.getElementById('dialogo-texto').textContent = opciones.texto;
    document.getElementById('dialogo-campo').hidden = !opciones.campo;
    var aceptar = document.getElementById('dialogo-aceptar');
    aceptar.textContent = opciones.aceptar;
    aceptar.className = 'btn' + (opciones.peligro ? ' btn-danger' : '');
    dialogo.returnValue = '';
    dialogo.addEventListener('close', function () {
      if (dialogo.returnValue === 'aceptar') opciones.si(document.getElementById('nombre').value.trim());
    }, { once: true });
    dialogo.showModal();
  }

  function ir(destino) {
    if (location.hash === '#' + destino) pintar();
    else location.hash = destino;
  }

  function marca(sector) {
    return el('span', { class: 'sector-tag' }, icono(RP.SECTORES[sector].icono), RP.SECTORES[sector].nombre);
  }

  function logrados(sector) {
    return RP.delSector(sector).filter(function (caso) { return (datos.progreso[caso.id] || {}).final === 'l'; }).length;
  }

  function estadoCaso(id) {
    var avance = datos.progreso[id];
    if (!avance) return el('span', { class: 'badge' }, 'Sin jugar');
    return el('span', { class: 'badge ' + { l: 'is-good', p: 'is-warn', c: 'is-bad' }[avance.final] }, 'Mejor final: ' + RP.FINALES[avance.final].toLowerCase());
  }

  /* Partidas */
  function empezar(nueva) {
    function comenzar() {
      datos.partida = nueva;
      nueva.actual = RP.iniciarCaso(nueva.ids[0]);
      nueva.leido = false;
      guardar();
      ir('partida');
    }
    if (!datos.partida) return comenzar();
    preguntar({ titulo: 'Tienes una partida sin terminar', texto: 'Si empiezas otra, perderás el avance de esa partida. Los casos que ya terminaste se conservan.', aceptar: 'Empezar otra', si: comenzar });
  }

  function terminarCaso() {
    var partida = datos.partida;
    partida.terminados.push({ id: partida.actual.id, final: partida.actual.final, recorrido: partida.actual.recorrido });
    RP.anotar(datos.progreso, partida.actual.id, partida.actual.final);
  }

  function siguienteCaso() {
    var partida = datos.partida;
    if (partida.terminados.length < partida.ids.length) {
      partida.actual = RP.iniciarCaso(partida.ids[partida.terminados.length]);
      partida.leido = false;
      guardar();
      return pintar();
    }
    partida.actual = null;
    partida.fecha = Date.now();
    if (partida.tipo === 'partida') {
      datos.partidas += 1;
      datos.mejor = Math.max(datos.mejor, RP.puntuar(partida.terminados).total);
    }
    var antes = datos.vistas || [];
    var ahora = RP.insignias(datos).map(function (insignia) { return insignia.id; });
    partida.nuevas = ahora.filter(function (id) { return antes.indexOf(id) < 0; });
    datos.vistas = ahora;
    datos.ultima = partida;
    datos.partida = null;
    guardar();
    ir('resultados');
  }

  /* Pantallas */
  function inicio() {
    var ganadas = RP.insignias(datos);
    var hayDatos = Object.keys(datos.progreso).length > 0 || datos.partida;
    mostrar('Simulador offline', '', [
      el('section', { class: 'card welcome' },
        el('span', { class: 'sector-icon' }, icono('users')),
        el('h1', {}, 'Bienvenido al simulador'),
        el('p', {}, 'Cada partida trae cuatro casos de tu sector y uno transversal. Decide, mira la consecuencia y descubre qué funcionaba mejor.')),
      !guardable && el('p', { class: 'notice is-warning mt-6' }, icono('alert'), el('span', {}, 'Este navegador no permite guardar datos. Puedes jugar, pero perderás el avance al cerrar o recargar.')),
      datos.partida && el('section', { class: 'card resume mt-6', 'data-sector': datos.partida.sector },
        el('div', {}, el('h2', {}, 'Tienes una partida pendiente'),
          el('p', { class: 'text-muted' }, RP.SECTORES[datos.partida.sector].nombre + ', caso ' + Math.min(datos.partida.terminados.length + 1, datos.partida.ids.length) + ' de ' + datos.partida.ids.length)),
        el('a', { class: 'btn', href: '#partida' }, 'Continuar')),
      el('h2', { class: 'mt-12 text-center text-2xl' }, 'Elige tu sector'),
      el('ul', { class: 'sectors mt-6' }, ['salud', 'comercio', 'industria', 'agro'].map(function (clave) {
        var sector = RP.SECTORES[clave];
        return el('li', {}, el('a', { class: 'sector', href: '#' + clave, 'data-sector': clave },
          el('span', { class: 'sector-icon' }, icono(sector.icono)),
          el('span', { class: 'sector-name' }, sector.nombre),
          el('span', { class: 'text-muted' }, sector.lugar),
          el('span', { class: 'sector-progress' }, logrados(clave) + ' de ' + RP.delSector(clave).length + ' casos logrados')));
      })),
      el('p', { class: 'mt-8 text-center' }, el('a', { href: '#transversal' }, 'Ver los casos transversales'), ' (' + logrados('transversal') + ' de ' + RP.delSector('transversal').length + ' logrados)'),
      ganadas.length > 0 && el('section', { class: 'mt-10' }, el('h2', {}, 'Tus insignias'), listaInsignias(ganadas)),
      hayDatos && guardable && el('section', { class: 'mt-10 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-5' },
        el('p', { class: 'text-muted' }, 'Tu progreso está guardado solo en este dispositivo.'),
        el('button', { class: 'btn btn-quiet btn-danger', type: 'button', onclick: borrar }, icono('trash'), 'Borrar mis datos'))
    ]);
  }

  function listaInsignias(lista) {
    return el('ul', { class: 'badges mt-4' }, lista.map(function (insignia) {
      return el('li', {}, el('span', { class: 'medal' }, icono(insignia.icono)), el('span', {}, el('strong', {}, insignia.nombre), el('br'), el('span', { class: 'text-muted' }, insignia.texto)));
    }));
  }

  function borrar() {
    preguntar({
      titulo: '¿Borrar tus datos?', texto: 'Se eliminarán tu progreso, tus insignias y la partida pendiente de este dispositivo. No se puede deshacer.', aceptar: 'Borrar todo', peligro: true,
      si: function () {
        try { localStorage.removeItem(CLAVE); } catch (error) { /* No había nada guardado. */ }
        datos = vacios();
        document.getElementById('nombre').value = '';
        ir('inicio');
      }
    });
  }

  function sector(clave) {
    var info = RP.SECTORES[clave];
    mostrar(info.nombre, clave, [
      el('div', { class: 'page-head' },
        el('div', {}, el('h1', { class: 'sector-title' }, icono(info.icono), info.nombre), el('p', {}, info.lugar + '.')),
        clave !== 'transversal' && el('button', { class: 'btn', type: 'button', onclick: function () { empezar(RP.crearPartida(clave, datos.progreso)); } }, icono('play'), 'Jugar partida')),
      el('section', { class: 'card mt-6' },
        el('h2', {}, 'Practicar un solo caso'),
        el('ul', { class: 'plain-list mt-4' }, RP.delSector(clave).map(function (caso) {
          return el('li', { class: 'case' },
            el('div', { class: 'min-w-0' }, el('h3', {}, caso.titulo), el('p', { class: 'text-muted' }, RP.HABILIDADES[caso.habilidad] + ' · ' + RP.NIVELES[caso.nivel] + ' · ' + caso.minutos + ' min')),
            estadoCaso(caso.id),
            el('button', { class: 'btn btn-secondary', type: 'button', 'aria-label': (datos.progreso[caso.id] ? 'Repetir' : 'Practicar') + ': ' + caso.titulo, onclick: function () { empezar(RP.crearPractica(caso.id)); } }, datos.progreso[caso.id] ? 'Repetir' : 'Practicar'));
        })))
    ]);
  }

  function partida() {
    var actual = datos.partida;
    if (!actual) return ir('inicio');
    var caso = RP.casos[actual.actual.id];
    if (actual.actual.final) return finalCaso(actual, caso);
    return actual.leido ? decision(actual, caso) : presentar(actual, caso);
  }

  function posicion(actual) {
    if (actual.ids.length === 1) return null;
    var numero = actual.ids.indexOf(actual.actual.id) + 1;
    return el('p', { class: 'text-muted' }, 'Caso ' + numero + ' de ' + actual.ids.length);
  }

  function presentar(actual, caso) {
    mostrar(caso.titulo, caso.sector, [el('article', { class: 'card game' },
      el('div', { class: 'game-head' }, marca(caso.sector), posicion(actual)),
      el('h1', {}, caso.titulo),
      el('p', { class: 'situation' }, caso.contexto),
      el('div', {}, el('h2', {}, 'Con quién vas a tratar'),
        el('ul', { class: 'cast mt-3' }, caso.personajes.map(function (persona) { return el('li', {}, el('strong', {}, persona[0]), el('br'), el('span', { class: 'text-muted' }, persona[1])); }))),
      el('p', { class: 'text-muted' }, 'Competencia principal: ' + RP.HABILIDADES[caso.habilidad] + '. Dificultad: ' + RP.NIVELES[caso.nivel].toLowerCase() + '. Duración: ' + caso.minutos + ' minutos.'),
      el('div', { class: 'row justify-end' }, el('button', { class: 'btn', type: 'button', onclick: function () { actual.leido = true; guardar(); pintar(); } }, 'Empezar', icono('next'))))]);
  }

  /** Tres medidas: en confianza y tiempo conviene subir; en riesgo, bajar. */
  function medidas(valores, cambio) {
    return el('dl', { class: 'gauges' }, [['confianza', 'Confianza', 1], ['tiempo', 'Tiempo', 1], ['riesgo', 'Riesgo', -1]].map(function (medida, indice) {
      var valor = valores[medida[0]];
      var bueno = medida[2] > 0 ? valor : 100 - valor;
      var delta = cambio ? cambio[indice] : 0;
      return el('div', {},
        el('dt', {}, medida[1]),
        el('dd', {}, String(valor), delta !== 0 && el('span', { class: delta * medida[2] > 0 ? 'delta is-up' : 'delta is-down' }, (delta > 0 ? '+' : '−') + Math.abs(delta))),
        el('dd', { class: 'gauge-bar' }, medidor(valor, bueno < 35 ? 'is-bad' : bueno < 55 ? 'is-warn' : '', medida[1] + ': ' + valor + ' de 100')));
    }));
  }

  function decision(actual, caso) {
    var estado = actual.actual;
    var paso = caso.pasos[estado.paso];
    var resuelta = estado.elegida !== null;
    var elegida = estado.elegida;
    var opcion = resuelta ? paso[2][elegida] : null;
    var numero = estado.recorrido.length + (resuelta ? 0 : 1);
    var confirmar = el('button', { class: 'btn', type: 'button', disabled: true, onclick: function () {
      RP.decidir(estado, elegida);
      guardar();
      pintar();
      var resultado = principal.querySelector('.outcome');
      resultado.focus({ preventScroll: true });
      resultado.scrollIntoView({ block: 'center' });
    } }, 'Confirmar decisión');
    var botones = estado.orden.map(function (indice, lugar) {
      return el('button', { class: 'option', type: 'button', disabled: resuelta, 'aria-pressed': String(indice === elegida), onclick: function (evento) {
        elegida = indice;
        botones.forEach(function (boton) { boton.setAttribute('aria-pressed', String(boton === evento.currentTarget)); });
        confirmar.disabled = false;
      } }, el('span', { class: 'option-key', 'aria-hidden': 'true' }, 'ABC'.charAt(lugar)), el('span', {}, paso[2][indice][2]));
    });

    mostrar(caso.titulo, caso.sector, [el('article', { class: 'card game' },
      el('div', { class: 'game-head' }, marca(caso.sector), posicion(actual)),
      el('div', {}, el('h1', {}, caso.titulo), el('p', { class: 'text-muted mt-1' }, 'Decisión ' + numero + ' · ' + RP.HABILIDADES[paso[0]])),
      medidas(estado.medidas, opcion && opcion.slice(5)),
      el('p', { class: 'situation' }, paso[1]),
      el('div', { class: 'options', role: 'group', 'aria-label': 'Elige qué haces' }, botones),
      resuelta && el('div', { class: 'outcome ' + { 2: 'is-good', 1: 'is-neutral', 0: 'is-bad' }[opcion[0]], role: 'group', tabindex: -1, 'aria-labelledby': 'consecuencia-titulo', 'aria-describedby': 'consecuencia-texto consecuencia-razon consecuencia-mejor' },
        el('h2', { class: 'outcome-title', id: 'consecuencia-titulo' }, icono(opcion[0] === 2 ? 'check' : opcion[0] === 1 ? 'info' : 'alert'), 'Decisión ' + RP.CALIDAD[opcion[0]]),
        el('p', { id: 'consecuencia-texto' }, opcion[3]),
        el('p', { class: 'text-muted', id: 'consecuencia-razon' }, opcion[4]),
        opcion[0] !== 2 && el('p', { id: 'consecuencia-mejor' }, el('strong', {}, 'Funcionaba mejor: '), paso[2].filter(function (otra) { return otra[0] === 2; })[0][2])),
      el('div', { class: 'row justify-end' }, resuelta
        ? el('button', { class: 'btn', type: 'button', onclick: function () {
          RP.avanzar(estado);
          if (estado.final) terminarCaso();
          guardar();
          pintar();
        } }, 'Continuar', icono('next'))
        : confirmar))]);
  }

  function finalCaso(actual, caso) {
    var estado = actual.actual;
    var texto = caso.finales[estado.final];
    var ultimo = actual.terminados.length >= actual.ids.length;
    mostrar(texto[0], caso.sector, [el('article', { class: 'card game' },
      el('div', { class: 'game-head' }, marca(caso.sector), posicion(actual)),
      el('p', {}, el('span', { class: 'badge ' + { l: 'is-good', p: 'is-warn', c: 'is-bad' }[estado.final] }, 'Final ' + RP.FINALES[estado.final].toLowerCase())),
      el('h1', {}, texto[0]),
      el('p', { class: 'situation' }, texto[1]),
      medidas(estado.medidas),
      el('div', { class: 'row justify-end' }, el('button', { class: 'btn', type: 'button', onclick: siguienteCaso }, ultimo ? 'Ver resultados' : 'Siguiente caso', icono('next'))))]);
  }

  function resultados() {
    var ultima = datos.ultima;
    if (!ultima) return ir('inicio');
    var puntaje = RP.puntuar(ultima.terminados);
    var nuevas = RP.insignias(datos).filter(function (insignia) { return (ultima.nuevas || []).indexOf(insignia.id) >= 0; });
    var otra = ultima.tipo === 'partida' ? RP.crearPartida : null;
    mostrar('Tus resultados', ultima.sector, [
      el('div', { class: 'page-head' }, el('div', {}, el('h1', {}, 'Tus resultados'), el('p', {}, ultima.tipo === 'partida' ? 'Partida de ' + RP.SECTORES[ultima.sector].nombre : RP.casos[ultima.ids[0]].titulo)),
        el('button', { class: 'btn btn-secondary', type: 'button', onclick: descargar }, icono('download'), 'Descargar reporte')),
      el('div', { id: 'aviso', role: 'status' }),
      el('section', { class: 'card mt-6 grid gap-8 md:grid-cols-2' },
        el('div', {}, el('p', { class: 'score' }, String(puntaje.total), ' ', el('small', {}, 'sobre 100')),
          el('p', { class: 'mt-3 text-muted' }, puntaje.total >= 80 ? 'Tus decisiones cuidaron a las personas y resolvieron el fondo.' : puntaje.total >= 50 ? 'Resolviste buena parte. Mira qué alternativas funcionaban mejor.' : 'Varias decisiones empeoraron la situación. Repite los casos y prueba otro camino.')),
        el('div', { class: 'grid gap-4' }, Object.keys(puntaje.habilidades).map(function (clave) {
          var valor = puntaje.habilidades[clave];
          return el('div', { class: 'skill' }, el('span', {}, RP.HABILIDADES[clave]), el('span', { class: 'tabular-nums' }, String(valor)), medidor(valor, valor < 50 ? 'is-bad' : valor < 75 ? 'is-warn' : '', RP.HABILIDADES[clave] + ': ' + valor + ' de 100'));
        }))),
      nuevas.length > 0 && el('section', { class: 'mt-8' }, el('h2', {}, 'Insignias nuevas'), listaInsignias(nuevas)),
      el('section', { class: 'mt-8 grid gap-4' }, el('h2', {}, 'Tu recorrido'), ultima.terminados.map(function (terminado) {
        var caso = RP.casos[terminado.id];
        return el('details', { class: 'card review' },
          el('summary', {}, el('span', { class: 'review-title' }, caso.titulo), el('span', { class: 'badge ' + { l: 'is-good', p: 'is-warn', c: 'is-bad' }[terminado.final] }, RP.FINALES[terminado.final])),
          el('ol', { class: 'trail mt-5' }, RP.detalle(terminado.id, terminado.recorrido).map(function (paso) {
            return el('li', {}, el('div', { class: 'grid gap-1' }, el('p', { class: 'text-muted' }, paso.situacion), el('p', {}, el('strong', {}, 'Elegiste: '), paso.opcion), el('p', {}, el('strong', {}, 'Decisión ' + RP.CALIDAD[paso.calidad] + '. '), paso.razon),
              paso.calidad !== 2 && el('p', {}, el('strong', {}, 'Funcionaba mejor: '), paso.mejor)));
          })),
          el('button', { class: 'btn btn-secondary mt-5', type: 'button', onclick: function () { empezar(RP.crearPractica(terminado.id)); } }, icono('retry'), 'Repetir este caso'));
      })),
      el('div', { class: 'row mt-8' },
        otra && el('button', { class: 'btn', type: 'button', onclick: function () { empezar(otra(ultima.sector, datos.progreso)); } }, 'Jugar otra partida'),
        el('a', { class: 'btn btn-secondary', href: '#' + ultima.sector }, 'Ver casos de ' + RP.SECTORES[ultima.sector].nombre))
    ]);
  }

  function descargar() {
    preguntar({
      titulo: 'Descargar reporte', texto: 'Es un resumen de tu práctica en PDF, no un certificado. El nombre no se guarda.', aceptar: 'Descargar', campo: true,
      si: function (nombre) {
        function crear() {
          RP.reporte(datos.ultima, nombre).save('reporte-rolplay-' + new Date(datos.ultima.fecha).toLocaleDateString('sv') + '.pdf');
        }
        if (window.jspdf) return crear();
        var libreria = el('script', { src: 'assets/js/vendor/jspdf.umd.min.js' });
        libreria.addEventListener('load', crear);
        libreria.addEventListener('error', function () {
          libreria.remove();
          document.getElementById('aviso').replaceChildren(el('p', { class: 'notice is-error mt-6' }, icono('alert'), el('span', {}, 'No se pudo crear el PDF. Comprueba que descomprimiste todos los archivos e inténtalo de nuevo.')));
        });
        document.head.append(libreria);
      }
    });
  }

  function pintar() {
    var destino = location.hash.slice(1);
    if (RP.SECTORES[destino]) return sector(destino);
    if (destino === 'partida') return partida();
    if (destino === 'resultados') return resultados();
    return inicio();
  }

  /* El sitio web es otro lugar: solo se ofrece si hay conexión. */
  function conexion() {
    var enlace = document.getElementById('sitio-web');
    enlace.hidden = !navigator.onLine;
    if (location.protocol !== 'file:') enlace.href = '../';
  }

  document.getElementById('saltar').addEventListener('click', function (evento) {
    evento.preventDefault();
    principal.focus();
  });
  window.addEventListener('hashchange', pintar);
  window.addEventListener('online', conexion);
  window.addEventListener('offline', conexion);
  conexion();
  pintar();

  if ('serviceWorker' in navigator && location.protocol !== 'file:') {
    navigator.serviceWorker.register('sw.js').catch(function () { /* Sin él, la página funciona igual con conexión. */ });
  }
})();
