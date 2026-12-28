/* Reglas del simulador, sin interfaz. Son scripts clásicos para que funcionen al abrir el archivo con doble clic. */
var RP = (function () {
  'use strict';

  var SECTORES = {
    salud: { nombre: 'Salud', icono: 'heart', lugar: 'Hospitales, laboratorios, hogares y consultorios' },
    comercio: { nombre: 'Comercio y Servicios', icono: 'store', lugar: 'Almacenes, supermercados, restaurantes y cafeterías' },
    industria: { nombre: 'Industria', icono: 'factory', lugar: 'Plantas, líneas de producción y bodegas' },
    agro: { nombre: 'Agroambiental', icono: 'leaf', lugar: 'Fincas, cultivos, hatos y fuentes de agua' },
    transversal: { nombre: 'Transversal', icono: 'users', lugar: 'Situaciones que ocurren en cualquier equipo' }
  };
  var HABILIDADES = { com: 'Comunicación', lid: 'Liderazgo', equ: 'Trabajo en equipo', dec: 'Toma de decisiones' };
  var NIVELES = { 1: 'Básico', 2: 'Intermedio', 3: 'Avanzado' };
  var FINALES = { l: 'Logrado', p: 'Parcial', c: 'Crítico' };
  var CALIDAD = { 2: 'acertada', 1: 'aceptable', 0: 'desacertada' };
  var INICIO = { confianza: 60, tiempo: 70, riesgo: 40 };
  var casos = {};

  function registrar(sector, id, titulo, habilidad, nivel, minutos, contexto, personajes, pasos, finales) {
    casos[id] = {
      sector: sector, id: id, titulo: titulo, habilidad: habilidad, nivel: nivel, minutos: minutos,
      contexto: contexto, personajes: personajes, pasos: pasos, finales: finales
    };
  }

  function delSector(sector) {
    return Object.keys(casos).map(function (id) { return casos[id]; }).filter(function (caso) { return caso.sector === sector; });
  }

  function mezclar(lista, azar) {
    var copia = lista.slice();
    for (var i = copia.length - 1; i > 0; i--) {
      var j = Math.floor(azar() * (i + 1));
      var temporal = copia[i];
      copia[i] = copia[j];
      copia[j] = temporal;
    }
    return copia;
  }

  /** Elige primero los casos menos jugados. Nunca completa con otro sector. */
  function elegir(sector, cantidad, progreso, azar) {
    return mezclar(delSector(sector), azar).sort(function (a, b) {
      return ((progreso[a.id] || {}).veces || 0) - ((progreso[b.id] || {}).veces || 0);
    }).slice(0, cantidad).map(function (caso) { return caso.id; });
  }

  function crearPartida(sector, progreso, azar) {
    azar = azar || Math.random;
    var ids = elegir(sector, 4, progreso, azar).concat(elegir('transversal', 1, progreso, azar));
    return { tipo: 'partida', sector: sector, ids: mezclar(ids, azar), terminados: [], actual: null };
  }

  function crearPractica(id) {
    return { tipo: 'caso', sector: casos[id].sector, ids: [id], terminados: [], actual: null };
  }

  function iniciarCaso(id, azar) {
    return { id: id, paso: '1', orden: mezclar([0, 1, 2], azar || Math.random), elegida: null, recorrido: [], final: null, medidas: Object.assign({}, INICIO) };
  }

  function limitar(valor) { return Math.max(0, Math.min(100, valor)); }

  /** Registra la decisión del paso actual. Una segunda llamada en el mismo paso no cambia nada. */
  function decidir(estado, indice) {
    if (estado.elegida !== null || estado.final) return estado;
    var opcion = casos[estado.id].pasos[estado.paso][2][indice];
    estado.elegida = indice;
    estado.recorrido.push([estado.paso, indice]);
    estado.medidas.confianza = limitar(estado.medidas.confianza + opcion[5]);
    estado.medidas.tiempo = limitar(estado.medidas.tiempo + opcion[6]);
    estado.medidas.riesgo = limitar(estado.medidas.riesgo + opcion[7]);
    return estado;
  }

  function avanzar(estado, azar) {
    if (estado.elegida === null) return estado;
    var sigue = casos[estado.id].pasos[estado.paso][2][estado.elegida][1];
    if (sigue.charAt(0) === '!') {
      estado.final = sigue.charAt(1);
      return estado;
    }
    estado.paso = sigue;
    estado.elegida = null;
    estado.orden = mezclar([0, 1, 2], azar || Math.random);
    return estado;
  }

  /** Detalle legible de un recorrido guardado como [paso, opción]. */
  function detalle(id, recorrido) {
    return recorrido.map(function (decision) {
      var paso = casos[id].pasos[decision[0]];
      var opcion = paso[2][decision[1]];
      return {
        habilidad: paso[0], situacion: paso[1], opcion: opcion[2], calidad: opcion[0], consecuencia: opcion[3], razon: opcion[4],
        mejor: paso[2].filter(function (otra) { return otra[0] === 2; })[0][2]
      };
    });
  }

  /** Puntaje sobre 100, total y por competencia, a partir de casos terminados. */
  function puntuar(terminados) {
    var suma = {}, cantidad = {}, total = 0, decisiones = 0;
    terminados.forEach(function (terminado) {
      detalle(terminado.id, terminado.recorrido).forEach(function (decision) {
        suma[decision.habilidad] = (suma[decision.habilidad] || 0) + decision.calidad;
        cantidad[decision.habilidad] = (cantidad[decision.habilidad] || 0) + 1;
        total += decision.calidad;
        decisiones += 1;
      });
    });
    var habilidades = {};
    Object.keys(HABILIDADES).forEach(function (clave) {
      if (cantidad[clave]) habilidades[clave] = Math.round(suma[clave] / cantidad[clave] * 50);
    });
    return { total: decisiones ? Math.round(total / decisiones * 50) : 0, habilidades: habilidades, decisiones: decisiones };
  }

  /** Insignias que corresponden al progreso guardado. */
  function insignias(datos) {
    var ganadas = [];
    var ids = Object.keys(datos.progreso);
    if (ids.length) ganadas.push({ id: 'primer-caso', nombre: 'Primer caso', texto: 'Terminaste tu primer caso.', icono: 'flag' });
    if (datos.partidas > 0) ganadas.push({ id: 'partida', nombre: 'Partida completa', texto: 'Terminaste una partida de cinco casos.', icono: 'medal' });
    if (datos.mejor >= 90) ganadas.push({ id: 'excelencia', nombre: 'Criterio firme', texto: 'Lograste 90 puntos o más en una partida.', icono: 'star' });
    if (ids.some(function (id) { return datos.progreso[id].mejoro; })) {
      ganadas.push({ id: 'revancha', nombre: 'Segunda oportunidad', texto: 'Repetiste un caso y llegaste al final logrado.', icono: 'retry' });
    }
    Object.keys(SECTORES).forEach(function (sector) {
      var propios = delSector(sector);
      if (propios.length && propios.every(function (caso) { return (datos.progreso[caso.id] || {}).final === 'l'; })) {
        ganadas.push({ id: 'sector-' + sector, nombre: SECTORES[sector].nombre, texto: 'Lograste todos los casos.', icono: SECTORES[sector].icono });
      }
    });
    return ganadas;
  }

  /** Guarda el mejor final de cada caso y cuántas veces se jugó. */
  function anotar(progreso, id, final) {
    var valor = { c: 0, p: 1, l: 2 };
    var previo = progreso[id];
    var mejora = previo && valor[final] > valor[previo.final];
    progreso[id] = {
      veces: (previo ? previo.veces : 0) + 1,
      final: !previo || mejora ? final : previo.final,
      mejoro: Boolean((previo && previo.mejoro) || (mejora && final === 'l'))
    };
  }

  return {
    SECTORES: SECTORES, HABILIDADES: HABILIDADES, NIVELES: NIVELES, FINALES: FINALES, CALIDAD: CALIDAD, INICIO: INICIO, casos: casos,
    registrar: registrar, delSector: delSector, crearPartida: crearPartida, crearPractica: crearPractica, iniciarCaso: iniciarCaso,
    decidir: decidir, avanzar: avanzar, detalle: detalle, puntuar: puntuar, insignias: insignias, anotar: anotar
  };
})();
var caso = RP.registrar;
