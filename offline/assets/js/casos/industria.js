caso('industria', 'ind-guarda', 'La guarda de la cortadora', 'dec', 2, 6,
  'Operas una cortadora en una planta de muebles metálicos. Hay un pedido que debe salir hoy.',
  [['Ramiro', 'operario con 15 años en la planta'], ['Ingeniera Luz', 'jefa de producción'], ['Óscar', 'técnico de mantenimiento']],
  {
    1: ['dec', 'Al llegar, notas que la guarda de seguridad de la cortadora no está puesta. Ramiro te dice: «La quité anoche; así rinde el doble».', [
      [2, '2a', 'No encender la máquina y pedirle a Ramiro que te diga dónde está la guarda.', 'Ramiro resopla, pero te señala el estante. La máquina sigue apagada.', 'Una máquina sin protección no se usa, sin importar el pedido.', 5, -10, -25],
      [1, '2a', 'Buscar tú la guarda y ponerla sin decir nada.', 'La pones, pero un tornillo no ajusta. Ramiro se da cuenta y pregunta qué haces.', 'La intención es buena; falta que alguien autorizado revise el montaje.', 0, -10, -5],
      [0, '2b', 'Trabajar con cuidado y a buen ritmo: Ramiro lo ha hecho así por años y el pedido sale hoy.', 'A la media hora, una lámina se devuelve y pasa muy cerca de tu mano.', 'La experiencia no detiene una lámina; la guarda sí.', -5, 10, 35],
    ]],
    '2a': ['com', 'La guarda no queda firme: le falta un tornillo. Ramiro insiste en que el pedido no puede esperar.', [
      [2, '3a', 'Llamar a Óscar, bloquear la máquina y avisarle a la ingeniera Luz del retraso.', 'Óscar llega en veinte minutos. Luz pasa parte del corte a otra máquina.', 'Con el aviso a tiempo, producción puede reorganizarse sin exponer a nadie.', 10, -10, -20],
      [1, '3a', 'Llamar a Óscar y esperar a que la arregle.', 'Óscar llega, pero Luz se entera del retraso una hora después.', 'La seguridad quedó bien atendida; faltó informar a quien planea.', 0, -20, -10],
      [0, '3b', 'Sujetar la guarda con alambre mientras sale el pedido y pedirle a Óscar que la arregle en la tarde.', 'El alambre vibra. A los diez minutos la guarda se mueve y roza la cuchilla.', 'Un arreglo improvisado da una falsa sensación de protección.', -10, 5, 35],
    ]],
    '2b': ['dec', 'Te tiemblan las manos. Ramiro se ríe: «Eso pasa todos los días». Quedan cuarenta piezas.', [
      [2, '3b', 'Apagar la máquina y decirle que no sigues hasta que esté la guarda.', 'Ramiro deja de reírse. La línea se detiene y Luz viene a preguntar.', 'Un susto es un aviso: seguir igual es esperar el accidente.', 5, -15, -25],
      [1, '3b', 'Pedirle a Ramiro que haga él los cortes.', 'Ramiro sigue sin guarda. Tú estás a salvo, pero él no.', 'Pasar el riesgo a otra persona no lo elimina.', -5, 0, 15],
      [0, '!c', 'Seguir, pero más despacio.', 'Quince piezas después, la lámina se devuelve otra vez y te corta el antebrazo.', 'Bajar la velocidad no reemplaza la protección.', -15, -20, 45],
    ]],
    '3a': ['lid', 'La máquina ya funciona con su guarda. Ramiro murmura que por tu culpa se perdió la mañana. Otros escuchan.', [
      [2, '!l', 'Preguntarle qué le estorba de la guarda y llevar juntos esa mejora a la ingeniera.', 'Explica que tapa la guía de corte. Luz aprueba una guarda transparente.', 'Entender por qué alguien evita la norma permite una solución que sí use.', 15, 0, -20],
      [1, '!p', 'Responderle que la norma es para todos y que ningún pedido vale más que una mano.', 'Nadie discute. Semanas después, la guarda vuelve a aparecer en el estante.', 'Es verdad, pero no resuelve el motivo por el que la quitan.', -5, 0, 10],
      [0, '!p', 'Quedarte en silencio para evitar una discusión.', 'Los demás concluyen que lo tuyo fue una exageración.', 'El silencio deja que la versión insegura se vuelva costumbre.', -10, 0, 15],
    ]],
    '3b': ['com', 'La ingeniera Luz pregunta por qué está parada la línea y qué pasó con la guarda.', [
      [2, '!p', 'Contarle los hechos completos, incluido que tú también trabajaste sin ella.', 'Luz registra el casi accidente y suspende el uso hasta la revisión.', 'Incluir tu parte hace creíble el reporte y permite prevenir.', 10, -10, -20],
      [1, '!p', 'Decirle que la guarda está dañada y que falta un tornillo.', 'Mantenimiento la arregla. Nadie se entera de que la quitan a propósito.', 'Es una verdad incompleta: esconde la causa.', 0, -5, 10],
      [0, '!c', 'Decirle que solo fue una falla menor y retomar el trabajo.', 'Al día siguiente otra persona usa la máquina sin guarda y sufre una lesión.', 'Ocultar el riesgo se lo entrega a quien no lo conoce.', -20, 5, 40],
    ]],
  },
  {
    l: ['Pedido a salvo, manos también', 'La planta entregó y tiene una guarda que la gente sí quiere usar.'],
    p: ['Riesgo aplazado', 'Nadie salió herido, pero la costumbre de quitar la guarda sigue viva.'],
    c: ['El accidente avisó', 'Las señales estaban ahí y se dejaron pasar.'],
  });

caso('industria', 'ind-lote', 'Medio milímetro', 'com', 2, 6,
  'Haces control de calidad en una fábrica de empaques plásticos. Mides una muestra de cada lote.',
  [['Fabián', 'supervisor de línea'], ['Claudia', 'jefa de calidad'], ['Alimentos del Valle', 'cliente']],
  {
    1: ['dec', 'Tres tapas de la muestra miden medio milímetro más de lo permitido. El camión llega en una hora.', [
      [2, '2a', 'Repetir la medición con otras diez tapas y separar el lote mientras tanto.', 'Cuatro de las diez están fuera de medida. Ya no es una casualidad.', 'Confirmar con más datos evita falsas alarmas y envíos defectuosos.', 5, -10, -20],
      [1, '2a', 'Avisar de inmediato que el lote está malo.', 'Fabián pide pruebas. Debes volver a medir, ya con todos mirando.', 'Avisar pronto es bueno, pero tres piezas no bastan para rechazar.', -5, -10, -5],
      [0, '2b', 'Aprobar el lote: son solo tres tapas, medio milímetro casi no se nota y el camión viene en camino.', 'El lote pasa a despacho con tu firma. Claudia pide revisar los registros.', 'La tolerancia existe porque esa diferencia sí afecta el uso.', -10, 5, 30],
    ]],
    '2a': ['com', 'Fabián te dice: «Si no sale hoy, perdemos al cliente. Tú firmas y yo respondo».', [
      [2, '3a', 'Mostrarle las medidas y proponer llamar juntos a Claudia antes de que llegue el camión.', 'Fabián mira la tabla. Acepta llamar, aunque sigue preocupado.', 'Los datos cambian la discusión: ya no es tu opinión contra la suya.', 10, -5, -15],
      [1, '3a', 'Decirle que no puedes firmar y dejarle la decisión.', 'Fabián llama a Claudia, molesto. Ella les pide a los dos que vayan.', 'Sostener el límite es correcto; ayudar con una salida habría sido mejor.', -10, -5, -10],
      [0, '3b', 'Firmar, siempre que él te escriba un mensaje donde se haga responsable de lo que pase con el lote.', 'El mensaje llega. El lote se carga y tu firma queda en el registro.', 'Un mensaje no cambia que tú certificaste algo que sabías falso.', -5, 5, 35],
    ]],
    '2b': ['com', 'Claudia te pregunta por qué aprobaste un lote con tres medidas por fuera. El camión todavía está en la planta.', [
      [2, '3b', 'Admitir el error y pedir que detengan el despacho.', 'El camión espera. Claudia está molesta, pero alcanza a frenar el envío.', 'Corregir antes de que el producto salga cuesta mucho menos.', 5, -10, -20],
      [1, '3b', 'Explicarle que la diferencia te pareció muy pequeña.', 'Claudia ordena detener el camión y te pide repasar la norma.', 'Ser sincero ayuda, aunque la decisión de frenar era tuya.', -5, -10, -5],
      [0, '!c', 'Decirle que debió ser un error al anotar.', 'El camión sale. Dos días después devuelven todo el lote por fugas.', 'Una mentira pequeña dejó salir un problema grande.', -30, 5, 40],
    ]],
    '3a': ['dec', 'Claudia escucha a los dos. Hay diez mil tapas y no todas están malas. ¿Qué propones?', [
      [2, '!l', 'Separar las tapas buenas para un envío parcial y contarle al cliente cuándo va el resto.', 'El cliente acepta el envío parcial. Descubren que un molde estaba desgastado.', 'Una entrega parcial y honesta cuida al cliente y da tiempo para corregir.', 15, -5, -20],
      [1, '!p', 'Detener todo y producir un lote nuevo completo, para no correr ningún riesgo con el cliente.', 'El producto sale perfecto, tres días tarde. El cliente reclama por la demora.', 'Es seguro, pero había una opción menos costosa.', 0, -25, -15],
      [0, '!p', 'Enviarlo completo y advertirle al cliente que puede haber algunas defectuosas.', 'El cliente devuelve el lote: no tiene cómo revisar diez mil tapas.', 'Avisar no traslada tu responsabilidad de revisar.', -20, 0, 20],
    ]],
    '3b': ['lid', 'El lote quedó en duda y el cliente llama a preguntar por su pedido. Claudia te pasa el teléfono.', [
      [2, '!p', 'Decirle que detectaron una falla de medida y darle una fecha que ya confirmaste.', 'Al cliente no le gusta el retraso, pero agradece saberlo antes.', 'Una mala noticia a tiempo permite al cliente reorganizarse.', 10, -10, -15],
      [1, '!p', 'Decirle que hay un retraso por razones técnicas.', 'Pide detalles que no le das. Queda esperando, con dudas.', 'Informar a medias mantiene la incertidumbre.', -5, -5, 0],
      [0, '!c', 'Decirle que el pedido ya va en camino.', 'Una hora después descubre que no es cierto y cancela el contrato.', 'Ganar unas horas con una mentira costó toda la relación.', -35, 0, 35],
    ]],
  },
  {
    l: ['Calidad que se sostiene', 'El cliente recibió tapas buenas y la planta encontró la causa de la falla.'],
    p: ['Entrega con costo', 'El producto defectuoso no llegó al cliente, pero hubo demoras o molestias evitables.'],
    c: ['Firma sin respaldo', 'Alguien certificó lo que no era cierto y el cliente dejó de confiar.'],
  });

caso('industria', 'ind-turnos', 'El turno de la noche', 'equ', 1, 6,
  'Trabajas en el turno de la mañana de una planta de alimentos. La línea debe entregarse limpia y con un registro.',
  [['Beatriz', 'lidera el turno de la noche'], ['Hugo', 'compañero de tu turno'], ['Mónica', 'coordinadora']],
  {
    1: ['equ', 'Es la tercera vez en la semana que la línea aparece sucia. Hugo propone dejarles hoy la línea igual «para que aprendan».', [
      [2, '2a', 'Limpiar, anotar la hora y el estado, y buscar a Beatriz para entender qué pasa.', 'Beatriz te cuenta que les redujeron el turno media hora y no alcanzan.', 'Preguntar antes de juzgar revela causas que desde afuera no se ven.', 15, -10, -10],
      [1, '2a', 'Limpiar y contarle a Mónica lo que está pasando.', 'Mónica pide una reunión. Beatriz llega a la defensiva, porque nadie le habló antes.', 'Escalar es válido, pero hablar primero cuida la relación.', -5, -10, 0],
      [0, '2b', 'Apoyar la idea de Hugo: ya se lo han dicho varias veces y quizá así entiendan lo que se siente.', 'La noche encuentra la línea sucia. A la mañana siguiente está peor.', 'La revancha convierte un problema de limpieza en una pelea.', -25, 5, 25],
    ]],
    '2a': ['com', 'Hugo no cree lo del tiempo: «Eso es pura excusa». Los demás de tu turno lo escuchan.', [
      [2, '3a', 'Contarles lo que explicó Beatriz e invitar a Hugo a ver juntos el cambio de turno.', 'Hugo va y toma el tiempo: faltan veinticinco minutos para terminar bien.', 'Ver los hechos convence más que discutir opiniones.', 15, -5, -10],
      [1, '3a', 'Pedirle que le dé una oportunidad al otro turno, porque todos hemos tenido semanas difíciles.', 'Hugo acepta de mala gana. Nadie comprueba si el tiempo alcanza.', 'Evitas la pelea, pero la duda sigue viva.', 0, 0, 0],
      [0, '3b', 'Darle la razón para no llevarle la contraria.', 'El comentario llega a Beatriz esa misma noche. Deja de contestarte.', 'Por evitar una incomodidad, perdiste a tu aliada en el otro turno.', -25, 0, 15],
    ]],
    '2b': ['dec', 'La suciedad acumulada dejó residuos en una banda que toca el producto. Faltan diez minutos para arrancar.', [
      [2, '3b', 'No arrancar, limpiar a fondo y avisarle a Mónica por qué.', 'La producción empieza tarde. Mónica pregunta cómo llegaron a esto.', 'En alimentos, la limpieza va antes que la hora de arranque.', 5, -20, -25],
      [1, '3b', 'Limpiar solo la banda y arrancar a tiempo.', 'El producto sale bien, pero el resto de la línea queda sin revisar.', 'Redujiste el riesgo principal y dejaste otros abiertos.', 0, -5, 0],
      [0, '!c', 'Arrancar igual; fue la noche la que dejó sucio.', 'El laboratorio detecta contaminación. Se pierde toda la producción del día.', 'Quien consume el producto no sabe de peleas entre turnos.', -25, -15, 45],
    ]],
    '3a': ['lid', 'Mónica reúne a los dos turnos y pregunta qué hacer. Tú tienes los tiempos anotados.', [
      [2, '!l', 'Mostrar los tiempos y proponer que ambos turnos compartan quince minutos de limpieza.', 'Beatriz y Hugo ajustan la idea. En una semana la línea amanece limpia.', 'Datos y una propuesta donde todos ponen algo facilitan el acuerdo.', 20, 0, -20],
      [1, '!p', 'Pedir que le devuelvan la media hora a la noche.', 'Mónica promete consultarlo. Mientras tanto, todo sigue igual.', 'Es justo, pero depende de otra persona y puede tardar.', 5, 0, 5],
      [0, '!p', 'Pedir una sanción para el turno que entregue la línea sucia, con fotos y hora como prueba.', 'Los turnos empiezan a tomarse fotos para acusarse.', 'La sanción no crea el tiempo que falta.', -25, 0, 10],
    ]],
    '3b': ['com', 'Mónica cita a los dos turnos por el conflicto. Beatriz te mira y dice: «Ustedes también dejaron la línea sucia».', [
      [2, '!p', 'Reconocerlo, disculparte y pedirle que explique qué está pasando en la noche.', 'El tono baja. Por primera vez se habla de la media hora que les quitaron.', 'Admitir tu parte abre espacio para que el otro cuente la suya.', 15, -5, -10],
      [1, '!p', 'Decir que mejor empiecen de cero desde hoy.', 'Todos aceptan. Dos semanas después, la línea vuelve a aparecer sucia.', 'Hay buena voluntad, pero falta entender la causa.', 5, 0, 5],
      [0, '!c', 'Responder que ellos empezaron.', 'La reunión termina a gritos. Mónica separa a los equipos y varias personas piden traslado.', 'Buscar quién empezó no limpia la línea.', -30, -5, 25],
    ]],
  },
  {
    l: ['Dos turnos, un equipo', 'La línea se entrega limpia porque ambos turnos resolvieron la falta de tiempo.'],
    p: ['Tregua', 'La pelea bajó, pero la causa todavía puede traerla de vuelta.'],
    c: ['La guerra de los turnos', 'El conflicto pudo más que el trabajo, y la planta lo pagó.'],
  });

caso('industria', 'ind-casi', 'Casi pasa', 'com', 1, 5,
  'Eres auxiliar de bodega en una empresa de materiales de construcción. Los montacargas y las personas comparten el pasillo central.',
  [['Édgar', 'operador de montacargas'], ['Sandra', 'responsable de seguridad'], ['Iván', 'compañero']],
  {
    1: ['com', 'Édgar gira en la esquina y frena a un metro de Iván, que iba mirando el celular. No hay heridos. Ambos se ríen, nerviosos.', [
      [2, '2a', 'Acercarte, preguntar si están bien y decirles que esto hay que reportarlo.', 'Iván sigue temblando. Édgar cuenta que una estiba alta le tapaba la vista.', 'Que nadie resultara herido no significa que no haya nada que corregir.', 10, -5, -15],
      [1, '2a', 'Decirle a Iván que guarde el celular cuando camine por ahí, porque esta vez tuvo suerte.', 'Lo guarda. Luego Édgar menciona que además una estiba le tapaba la vista.', 'Tienes razón en una causa, pero había otra.', 0, 0, 0],
      [0, '2b', 'Reírte con ellos y seguir con lo tuyo.', 'Por la tarde, en la misma esquina, Édgar vuelve a frenar de golpe.', 'Un susto que se toma a la ligera suele repetirse.', 0, 5, 25],
    ]],
    '2a': ['equ', 'Édgar te pide que no lo reportes: teme que le quiten el permiso para manejar.', [
      [2, '3a', 'Decirle que lo reporten juntos y que incluyan lo de la estiba que tapaba la vista.', 'Édgar acepta. Al escribirlo, recuerda otros dos sustos en esa esquina.', 'Un reporte que describe condiciones, y no culpables, protege a todos.', 15, -5, -15],
      [1, '3a', 'Reportarlo tú sin mencionar su nombre.', 'Sandra necesita más detalles y termina buscando a Édgar.', 'Cumples con avisar, aunque sin él falta información importante.', -5, 0, -5],
      [0, '3b', 'Prometerle que no dirás nada: es buen operador, no hubo heridos y no quieres que pierda su trabajo.', 'La estiba sigue ahí. Al día siguiente, otra persona casi queda atrapada.', 'Tu silencio cuida a Édgar hoy y pone en riesgo a alguien mañana.', -5, 0, 30],
    ]],
    '2b': ['dec', 'Es el segundo susto del día en el mismo lugar. Ves que una estiba alta tapa toda la esquina.', [
      [2, '3b', 'Señalizar la esquina, pedir que muevan la estiba y avisarle a Sandra.', 'La estiba se mueve en diez minutos. Sandra pregunta por qué no supo del primero.', 'Controlar el peligro y avisar es lo primero, aunque sea tarde.', 5, -5, -25],
      [1, '3b', 'Avisarles a tus compañeros que tengan cuidado en la esquina.', 'Quienes te oyen pasan despacio. El turno siguiente no lo sabe.', 'La advertencia dura lo que dure la memoria de tu turno.', 5, 0, 5],
      [0, '!c', 'Evitar tú ese pasillo por hoy.', 'Una hora después, el montacargas golpea la pierna de un visitante.', 'Protegerte solo a ti deja el peligro intacto para los demás.', -20, 0, 45],
    ]],
    '3a': ['lid', 'Sandra revisa el pasillo y pide ideas al equipo. Todos se quedan callados.', [
      [2, '!l', 'Proponer un límite de altura en las esquinas y un paso marcado para peatones.', 'Édgar sugiere un espejo. En una semana todo está instalado.', 'Cambiar el lugar funciona mejor que depender solo de la atención.', 15, 0, -25],
      [1, '!p', 'Proponer una charla para todos sobre los peligros de usar el celular mientras caminan por la bodega.', 'La charla se hace. La esquina sigue tapada algunos días.', 'Atiende una causa, pero no la más peligrosa.', 5, 0, 5],
      [0, '!p', 'Guardar silencio como los demás.', 'Sandra pone un aviso en la pared. A la semana nadie lo mira.', 'Quienes conocen el lugar tienen la mejor información; si callan, se pierde.', -10, 0, 15],
    ]],
    '3b': ['com', 'Sandra reúne al equipo: quiere saber cuántas veces ha pasado esto. Édgar te mira.', [
      [2, '!p', 'Contar los sustos que viste y reconocer que debiste avisar antes.', 'Édgar también habla. Sandra ordena revisar todas las esquinas.', 'Tu ejemplo hace más fácil que los demás hablen.', 10, 0, -20],
      [1, '!p', 'Decir que la esquina es peligrosa, sin dar detalles.', 'Sandra toma nota. La solución tarda porque faltan datos.', 'Alertas del riesgo, pero sin lo necesario para priorizarlo.', 0, -5, 0],
      [0, '!c', 'Decir que solo fue esa vez.', 'Se cierra el caso. Un mes después hay un accidente en la misma esquina.', 'Ocultar los avisos previos impide prevenir el accidente.', -20, 5, 40],
    ]],
  },
  {
    l: ['Un susto que sirvió', 'La bodega corrigió la esquina antes de que alguien saliera herido.'],
    p: ['Avisado, no corregido', 'El riesgo ya se conoce, pero la solución quedó corta o tardará.'],
    c: ['Dejó de ser «casi»', 'Los avisos estuvieron ahí y nadie los convirtió en un cambio.'],
  });

caso('industria', 'ind-metodo', 'Así siempre lo hemos hecho', 'lid', 3, 7,
  'Trabajas en una planta de confección. Mediste el proceso y encontraste una forma de armar camisas con menos traslados.',
  [['Amparo', 'operaria con 20 años de experiencia'], ['Don Gustavo', 'jefe de planta'], ['Yeison', 'operario']],
  {
    1: ['com', 'Don Gustavo te da diez minutos para presentarle la idea al equipo. Amparo ya cruzó los brazos.', [
      [2, '2a', 'Mostrar lo que mediste y preguntar qué problemas le ven a la idea.', 'Amparo señala que las prendas gruesas no caben en la mesa nueva. Es un buen punto.', 'Pedir objeciones mejora la propuesta y hace que el equipo participe.', 15, -5, -10],
      [1, '2a', 'Explicar con entusiasmo todas las ventajas, para que el equipo vea cuánto tiempo se ahorraría.', 'A Yeison le gusta. Amparo comenta al final que las prendas gruesas no van a caber.', 'Convencer es parte del trabajo; escuchar primero habría ahorrado una sorpresa.', 0, 0, 5],
      [0, '2b', 'Decir que el método actual es ineficiente y que esto lo corrige.', 'Amparo responde: «Entonces llevamos veinte años haciéndolo mal». Nadie más habla.', 'Criticar el trabajo de los demás hace que defiendan lo viejo.', -25, 0, 15],
    ]],
    '2a': ['dec', 'Don Gustavo pregunta si pueden aplicarlo el lunes en toda la planta.', [
      [2, '3a', 'Sugerir una prueba de una semana en una sola línea, con Amparo en el equipo.', 'Amparo acepta con una condición: poder decir si no sirve.', 'Una prueba pequeña permite aprender sin arriesgar toda la producción.', 15, -5, -20],
      [1, '3a', 'Decir que sí, pero empezando con las camisas livianas.', 'Reduce el riesgo, aunque toda la planta cambia el mismo día y hay confusión.', 'Limitar el producto ayuda; limitar el número de personas ayudaba más.', 0, -10, 10],
      [0, '3b', 'Decir que sí: hay que aprovechar el respaldo del jefe antes de que aparezcan más objeciones.', 'El lunes hay retrasos en las tres líneas y nadie sabe a quién preguntar.', 'Un cambio grande sin prueba multiplica los errores.', -15, -20, 30],
    ]],
    '2b': ['lid', 'Después de la reunión, Amparo les dice a los demás que no van a cambiar nada. Yeison te lo cuenta.', [
      [2, '3b', 'Buscar a Amparo, disculparte por cómo lo dijiste y pedirle que revise la idea.', 'Amparo tarda en responder. Al final te muestra dos fallas que no habías visto.', 'Reparar la ofensa permite aprovechar lo que ella sabe.', 15, -5, -10],
      [1, '3b', 'Empezar a probar la idea solo con Yeison.', 'Los dos avanzan un poco, pero el resto los mira con distancia.', 'Consigues una prueba, aunque sin el equipo será difícil extenderla.', -5, 0, 5],
      [0, '!c', 'Pedirle a don Gustavo que obligue a todos.', 'El cambio se impone. Baja la producción y Amparo pide su traslado.', 'La obediencia sin convicción dura hasta que el jefe se va.', -35, -10, 30],
    ]],
    '3a': ['equ', 'La prueba reduce los traslados, pero a dos personas les duele la espalda en la mesa nueva.', [
      [2, '!l', 'Contar los dos resultados y ajustar con ellas la altura de la mesa antes de ampliar.', 'Con el ajuste desaparece la molestia. Amparo presenta los resultados contigo.', 'Una mejora que lastima a alguien no está terminada.', 20, -5, -20],
      [1, '!p', 'Ampliar el cambio ahora que da resultados y revisar la altura de las mesas un poco más adelante.', 'Se gana tiempo, pero aparecen más quejas de dolor.', 'Aplazar la solución multiplicó el problema.', -10, 5, 20],
      [0, '!p', 'Informar solo la reducción de traslados.', 'Don Gustavo celebra. Días después se entera de las quejas y pierde confianza en tus datos.', 'Ocultar la parte incómoda debilita todo lo demás.', -25, 0, 25],
    ]],
    '3b': ['com', 'La idea va a medias y hay malestar. Don Gustavo pregunta si vale la pena continuar.', [
      [2, '!p', 'Mostrar qué funcionó y qué no, y pedir una semana para corregirlo con el equipo.', 'Don Gustavo acepta una sola semana. Amparo dice que ayudará «a ver qué pasa».', 'La franqueza sobre los errores da credibilidad para seguir.', 15, -10, -15],
      [1, '!p', 'Proponer volver al método anterior mientras tanto.', 'Todo se normaliza. La mejora queda en un cajón.', 'Es prudente, pero se pierde lo aprendido.', 5, 0, -5],
      [0, '!c', 'Decirle que el problema es la resistencia de Amparo.', 'Don Gustavo la llama a su oficina. El equipo entero te deja de hablar.', 'Culpar a una persona esconde las fallas de tu propuesta.', -35, 0, 20],
    ]],
  },
  {
    l: ['Una mejora de todos', 'El método nuevo funciona mejor porque el equipo ayudó a corregirlo.'],
    p: ['Mejora en pausa', 'La idea tenía valor, pero todavía le falta apoyo o corregir sus fallas.'],
    c: ['Un cambio impuesto', 'Una buena idea fracasó por la forma de llevarla al equipo.'],
  });
