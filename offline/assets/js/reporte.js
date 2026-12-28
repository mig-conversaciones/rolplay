/* Reporte de práctica en PDF, creado en el propio equipo. */
RP.reporte = function (partida, nombre) {
  'use strict';
  var doc = new window.jspdf.jsPDF({ unit: 'mm', format: 'a4' });
  var margen = 20, ancho = 170, y = 22;
  var puntaje = RP.puntuar(partida.terminados);

  function linea(texto, opciones) {
    opciones = opciones || {};
    var tamano = opciones.tamano || 10.5;
    var sangria = opciones.sangria || 0;
    doc.setFont('helvetica', opciones.negrita ? 'bold' : 'normal');
    doc.setFontSize(tamano);
    doc.setTextColor.apply(doc, opciones.color || [29, 43, 51]);
    doc.splitTextToSize(texto, ancho - sangria).forEach(function (parte) {
      if (y > 275) { doc.addPage(); y = 20; }
      doc.text(parte, margen + sangria, y);
      y += tamano * 0.48;
    });
    y += opciones.despues === undefined ? 1.5 : opciones.despues;
  }

  doc.setProperties({ title: 'Reporte de práctica - RolPlay EDU', creator: 'RolPlay EDU' });
  linea('Reporte de práctica', { tamano: 20, negrita: true, color: [0, 48, 77], despues: 1 });
  linea('RolPlay EDU, versión offline', { color: [0, 120, 50], negrita: true, despues: 4 });
  if (nombre) linea('Nombre: ' + nombre);
  linea('Sector: ' + RP.SECTORES[partida.sector].nombre);
  linea('Fecha: ' + new Date(partida.fecha).toLocaleDateString('es-CO', { day: 'numeric', month: 'long', year: 'numeric' }), { despues: 4 });
  linea('Resultado: ' + puntaje.total + ' sobre 100', { tamano: 15, negrita: true, color: [0, 48, 77], despues: 2 });
  Object.keys(puntaje.habilidades).forEach(function (clave) {
    linea(RP.HABILIDADES[clave] + ': ' + puntaje.habilidades[clave]);
  });
  linea('Este documento resume una práctica. No es un certificado ni una evaluación oficial.', { tamano: 9.5, color: [71, 87, 95], despues: 5 });

  partida.terminados.forEach(function (terminado) {
    var caso = RP.casos[terminado.id];
    if (y > 245) { doc.addPage(); y = 20; }
    linea(caso.titulo + ' (' + RP.FINALES[terminado.final].toLowerCase() + ')', { tamano: 13, negrita: true, color: [0, 48, 77] });
    RP.detalle(terminado.id, terminado.recorrido).forEach(function (decision, indice) {
      linea((indice + 1) + '. ' + decision.opcion, { sangria: 3, despues: 0.5 });
      linea('Decisión ' + RP.CALIDAD[decision.calidad] + '. ' + decision.razon, { sangria: 8, color: [71, 87, 95], despues: decision.calidad === 2 ? 2 : 0.5 });
      if (decision.calidad !== 2) linea('Funcionaba mejor: ' + decision.mejor, { sangria: 8, color: [71, 87, 95], despues: 2 });
    });
    y += 3;
  });

  var paginas = doc.getNumberOfPages();
  for (var pagina = 1; pagina <= paginas; pagina++) {
    doc.setPage(pagina);
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(9);
    doc.setTextColor(71, 87, 95);
    doc.text('Página ' + pagina + ' de ' + paginas, margen + ancho, 288, { align: 'right' });
  }
  return doc;
};
