caso('comercio', 'com-cobro', 'El cobro doble', 'com', 1, 5,
  'Atiendes la caja de un almacén de calzado un sábado por la tarde.',
  [['Señora Gladys', 'clienta'], ['Mauricio', 'administrador'], ['Leidy', 'compañera de ventas']],
  {
    1: ['com', 'La señora Gladys te muestra el celular: le aparecen dos cobros por los mismos zapatos. Hay seis personas en la fila.', [
      [2, '2a', 'Mirar los dos movimientos con ella y buscar la venta en el sistema.', 'Encuentran una sola venta registrada y dos cobros con un minuto de diferencia.', 'Revisar los datos a su lado demuestra que tomas en serio su reclamo.', 10, -5, -10],
      [1, '2a', 'Llamar a Mauricio para que él se encargue.', 'Mauricio llega a los ocho minutos y te pide los datos que aún no habías tomado.', 'Pedir apoyo sirve más cuando ya tienes la información básica.', 0, -15, 0],
      [0, '2b', 'Decirle que los cobros dobles los devuelve el banco y pedirle que los llame, para seguir con la fila.', 'La señora Gladys se queda en el mostrador y les cuenta a los demás lo que pasó.', 'Puede que el banco intervenga, pero la venta ocurrió en tu caja.', -20, 5, 15],
    ]],
    '2a': ['dec', 'El segundo cobro aparece como «en proceso». No sabes si se va a devolver solo. Ella necesita ese dinero para el mercado.', [
      [2, '3a', 'Decirle qué sabes y qué no, y llamar ahora a la línea de soporte del datáfono.', 'Soporte confirma el error y da un número de caso con fecha de respuesta.', 'Hablar con franqueza de lo que no sabes y dar un paso concreto genera confianza.', 15, -10, -15],
      [1, '3a', 'Darle el número de soporte para que ella llame.', 'Ella llama, pero le piden un dato que solo tiene el almacén. Terminas ayudándole.', 'Le diste un camino, aunque la gestión le correspondía al almacén.', -5, -5, 0],
      [0, '3b', 'Asegurarle que esos cobros se devuelven solos y que mañana tendrá el dinero en su cuenta.', 'Se va tranquila. Al día siguiente el dinero no está y vuelve más molesta.', 'Prometer algo que no controlas crea un segundo problema.', -10, 5, 20],
    ]],
    '2b': ['com', 'Dos personas dejan la fila. Leidy te hace señas: la señora Gladys está grabando un video.', [
      [2, '3b', 'Acercarte, disculparte por no haberla atendido y pedirle los datos del cobro.', 'Deja de grabar y te muestra los movimientos, todavía seria.', 'Una disculpa concreta, seguida de una acción, permite empezar de nuevo.', 10, -5, -10],
      [1, '3b', 'Pedirle a Leidy que la atienda mientras tú sigues en la caja.', 'Leidy la escucha, pero no tiene acceso al sistema y debe volver contigo.', 'Alguien la atendió, aunque sin poder resolver.', 0, -5, 0],
      [0, '!c', 'Decirle que no tiene permiso para grabar dentro del almacén.', 'El video se publica con esa frase. Mauricio recibe llamadas toda la tarde.', 'Discutir por el video confirma que el reclamo no te importa.', -30, 0, 30],
    ]],
    '3a': ['equ', 'La señora Gladys se va con su número de caso. La fila terminó y Mauricio pregunta qué ocurrió.', [
      [2, '!l', 'Contarle el caso y sugerir una nota en caja con los pasos para cobros dobles.', 'La nota queda junto al datáfono. El lunes Leidy la usa con otro cliente.', 'Compartir la solución evita que cada persona empiece de cero.', 10, 0, -15],
      [1, '!p', 'Decirle que ya quedó reportado a soporte y que la clienta se fue tranquila con su número.', 'Mauricio asiente. El lunes, otro cobro doble vuelve a tomar media hora.', 'El caso se cerró bien, pero el equipo no aprendió de él.', 0, 5, 5],
      [0, '!p', 'Quejarte de que el datáfono siempre falla.', 'Mauricio responde que todos se quejan. No se toma ninguna medida.', 'Una queja sin datos ni propuesta es fácil de ignorar.', -5, 0, 10],
    ]],
    '3b': ['dec', 'La señora Gladys volvió con los extractos. Pide el dinero en efectivo ahora mismo, y tú no puedes autorizarlo.', [
      [2, '!p', 'Reconocer la demora, registrar el caso delante de ella y pedir a Mauricio que decida.', 'Mauricio ofrece una solución por escrito. Ella acepta, sin mucho entusiasmo.', 'Buscar a quien puede decidir y dejar constancia le devuelve seguridad.', 10, -10, -15],
      [1, '!p', 'Pedirle que espere unos días a que el banco responda.', 'Se va sin una fecha clara y llama todos los días.', 'Quizá sea cierto, pero sin fecha ni constancia suena a excusa.', -10, 0, 5],
      [0, '!c', 'Sacar el dinero de la caja y entregárselo para que se calme.', 'La caja no cuadra. Días después el banco también devuelve el dinero.', 'Saltarte la autorización te expone a ti y al almacén.', -10, 5, 35],
    ]],
  },
  {
    l: ['Reclamo resuelto', 'La clienta tiene un caso con fecha y el almacén sabe qué hacer la próxima vez.'],
    p: ['Resuelto a medias', 'El cobro está en trámite, pero hubo desgaste con la clienta o el equipo no aprendió del caso.'],
    c: ['La clienta no vuelve', 'El cobro doble era pequeño. La forma de responder lo hizo grande.'],
  });

caso('comercio', 'com-promo', 'La promoción sin existencias', 'dec', 2, 6,
  'Trabajas en un supermercado de barrio. Hoy empieza la promoción de aceite que anunciaron toda la semana.',
  [['Nelson', 'jefe de bodega'], ['Adriana', 'administradora'], ['Don Efraín', 'cliente de siempre']],
  {
    1: ['dec', 'Son las 9 y ya se vendió la mitad del aceite. Nelson te dice que el pedido grande no llegó y que quizá llegue mañana.', [
      [2, '2a', 'Avisarle a Adriana ya, con las unidades que quedan y la hora a la que se acabarían.', 'Adriana calcula contigo: al mediodía no habrá aceite. Todavía pueden decidir.', 'Un aviso temprano con números deja opciones; uno tardío, solo disculpas.', 10, -5, -15],
      [1, '2a', 'Llamar tú al proveedor, averiguar a qué hora llega el pedido y luego contarle todo a Adriana.', 'Te confirman que mañana. Pierdes media hora antes de contárselo a Adriana.', 'El dato era útil, pero quien decide debía enterarse al mismo tiempo.', 0, -15, 0],
      [0, '2b', 'Seguir vendiendo y ver qué pasa.', 'A las 11:30 se acaba. Llegan clientes que vinieron solo por la promoción.', 'Esperar a que el problema estalle elimina las salidas fáciles.', -10, -5, 25],
    ]],
    '2a': ['dec', 'Adriana te pregunta qué harías con las unidades que quedan. Afuera sigue el cartel: «Hasta agotar existencias».', [
      [2, '3a', 'Limitar la cantidad por persona y ofrecer un vale para reclamar mañana al mismo precio.', 'Más familias alcanzan a comprar. Quienes no, se llevan el vale.', 'Repartir mejor y cumplir después protege la palabra del supermercado.', 15, -5, -15],
      [1, '3a', 'Quitar el cartel para que no llegue más gente.', 'Baja la presión, aunque varios vecinos ya habían visto el anuncio y preguntan.', 'Deja de crecer el problema, pero no responde a quienes ya vinieron.', -5, 5, 0],
      [0, '3b', 'Subir un poco el precio para que el producto dure más y alcance hasta la tarde sin tener que cerrar la oferta.', 'Un cliente compara la etiqueta con el volante y reclama en voz alta.', 'Cambiar el precio anunciado incumple la oferta y rompe la confianza.', -25, 5, 30],
    ]],
    '2b': ['com', 'Don Efraín caminó veinte minutos para comprar el aceite. Te dice: «Ustedes siempre hacen lo mismo».', [
      [2, '3b', 'Reconocer que debieron avisar y preguntarle a Adriana qué pueden ofrecerle.', 'Adriana sale a hablar con él. Se dan cuenta de que hay diez personas en lo mismo.', 'Admitir la falla y buscar una respuesta es mejor que justificarse.', 5, -5, -10],
      [1, '3b', 'Mostrarle otras marcas de aceite con buen precio.', 'Se lleva una, sin muchas ganas. Los demás siguen esperando respuesta.', 'Una alternativa ayuda, pero no repara lo que se anunció.', 0, 0, 0],
      [0, '!c', 'Señalarle con amabilidad que el cartel dice «hasta agotar existencias» y que por eso se acabó.', 'Don Efraín deja la canasta en el piso y se va. Tres personas lo siguen.', 'Tener la razón en la letra pequeña no resuelve el malestar.', -30, 0, 20],
    ]],
    '3a': ['equ', 'La mañana salió bien. Adriana quiere evitar que se repita el próximo mes y te pide una idea.', [
      [2, '!l', 'Que bodega confirme las existencias antes de publicar una promoción.', 'Nelson acepta y propone la fecha límite. La siguiente promoción sale completa.', 'Unir a quien anuncia con quien abastece ataca la causa.', 10, 0, -20],
      [1, '!p', 'Pedir más cantidad de producto la próxima vez.', 'Ayuda si el proveedor cumple. Si vuelve a fallar, pasará lo mismo.', 'Más pedido no sirve si nadie confirma que llegó.', 0, 0, 5],
      [0, '!p', 'Pedir que Nelson esté más pendiente de sus proveedores.', 'Nelson se ofende: nadie le avisó de la fecha de la promoción.', 'Culpar a un área oculta que faltó coordinación entre todas.', -20, 0, 10],
    ]],
    '3b': ['lid', 'Hay diez personas reclamando en la entrada. Adriana está al teléfono y tus compañeros te miran.', [
      [2, '!p', 'Hablar con el grupo, explicar qué pasó y anotar los nombres para separarles producto.', 'La mayoría deja su nombre. Dos personas se van, pero sin discutir.', 'Dar la cara y ofrecer algo concreto ordena la situación.', 15, -10, -15],
      [1, '!p', 'Pedirles que esperen a que la administradora termine la llamada.', 'Esperan quince minutos con mala cara. Adriana sale sin saber qué decir.', 'Es prudente, aunque el silencio aumenta la molestia.', -10, -10, 5],
      [0, '!c', 'Cerrar la puerta un rato mientras se calman.', 'Alguien publica una foto de la puerta cerrada y la noticia corre por el barrio.', 'Cerrar la puerta comunica que no quieres responder.', -30, 0, 25],
    ]],
  },
  {
    l: ['Palabra cumplida', 'Los clientes recibieron la oferta y el equipo confirma ahora las existencias antes de anunciar.'],
    p: ['Un mal rato superado', 'La mayoría de los clientes quedó atendida, pero la confianza bajó o la causa sigue ahí.'],
    c: ['La oferta que espantó', 'La promoción que debía traer clientes terminó alejándolos.'],
  });

caso('comercio', 'com-reserva', 'Dos reservas, una mesa', 'equ', 2, 6,
  'Eres parte del servicio de un restaurante. Es viernes en la noche y el salón está lleno.',
  [['Camilo', 'tomó las reservas'], ['Chef Nubia', 'jefa de cocina'], ['Familia Ortiz', 'celebra un grado'], ['Señor Lozano', 'llega con cinco clientes']],
  {
    1: ['com', 'La familia Ortiz y el señor Lozano llegan al mismo tiempo, y ambos tienen reserva para la misma mesa de seis. Camilo se pone pálido.', [
      [2, '2a', 'Recibir a los dos grupos, decirles que hubo un error y pedirles cinco minutos.', 'No les gusta, pero aceptan. Tienes un momento para resolver con Camilo.', 'Reconocer el error de entrada evita que cada grupo culpe al otro.', 10, -5, -10],
      [1, '2a', 'Sentar a la familia Ortiz, que llegó unos segundos antes, y pedirle paciencia al otro grupo.', 'La familia queda contenta. El señor Lozano espera de pie, sin saber qué pasa.', 'Resolviste una parte; la otra también merecía una explicación.', -5, 5, 5],
      [0, '2b', 'Preguntarle a Camilo, delante de todos, cómo pudo equivocarse.', 'Camilo se queda callado. Los dos grupos empiezan a discutir entre sí.', 'Exponer a un compañero no consigue una mesa y daña al equipo.', -20, -5, 15],
    ]],
    '2a': ['equ', 'Camilo quiere irse a la bodega de la vergüenza. En la terraza hay dos mesas pequeñas que se podrían unir.', [
      [2, '3a', 'Pedirle que arme contigo la mesa de la terraza y que hablen del error después.', 'En cuatro minutos la mesa está lista. Camilo recupera la concentración.', 'En plena crisis, un compañero necesita una tarea clara y no un regaño.', 15, -5, -15],
      [1, '3a', 'Dejar que se calme y armar tú la mesa.', 'La mesa queda lista en diez minutos. El señor Lozano mira el reloj.', 'Cuidaste a Camilo, pero faltaron manos cuando más se necesitaban.', 0, -15, 0],
      [0, '3b', 'Decirle que lo resuelva él: tomó las reservas y sabe mejor que nadie qué les prometió.', 'Camilo ofrece la terraza sin revisar que está lloviznando.', 'Dejar solo a quien se equivocó suele producir otro error.', -20, -5, 20],
    ]],
    '2b': ['com', 'El señor Lozano dice que se va con sus clientes. La familia Ortiz pregunta si también pierde la mesa.', [
      [2, '3b', 'Disculparte por la escena y ofrecer a cada grupo una opción concreta.', 'La familia acepta la mesa. El señor Lozano acepta esperar diez minutos en la barra.', 'Una disculpa con opciones devuelve el control a los clientes.', 10, -5, -10],
      [1, '3b', 'Correr a buscar a la chef Nubia para que decida.', 'Nubia deja la cocina para atender el problema. Los pedidos se atrasan.', 'Pediste ayuda, pero moviste el problema a otra área.', -5, -15, 5],
      [0, '!c', 'Decirles que se pongan de acuerdo entre ellos.', 'El señor Lozano se va y la familia Ortiz también. La mesa queda vacía.', 'Los clientes no deben resolver un error del restaurante.', -35, 0, 20],
    ]],
    '3a': ['com', 'Los dos grupos ya están sentados. La cocina no sabe que ahora hay doce personas más o menos al tiempo.', [
      [2, '!l', 'Avisarle a la chef Nubia y acordar qué mesa sale primero.', 'Nubia organiza los platos. Los dos grupos comen a tiempo.', 'Lo que cambia en el salón cambia en la cocina; avisar evita otra crisis.', 10, 5, -15],
      [1, '!p', 'Tomar rápido los dos pedidos y enviarlos juntos a la cocina para recuperar el tiempo perdido.', 'Los platos salen con veinte minutos de retraso y hay que ofrecer disculpas.', 'La rapidez sin coordinación solo cambió el problema de lugar.', -5, -10, 5],
      [0, '!p', 'Decirle a la cocina que se apure con todo.', 'Nubia responde que no es adivina. Dos platos salen equivocados.', 'Presionar sin explicar deja al otro equipo sin información.', -20, -5, 15],
    ]],
    '3b': ['lid', 'La noche sigue tensa. El grupo del señor Lozano está incómodo y Camilo no levanta la mirada.', [
      [2, '!p', 'Mover al grupo a un lugar seco y pedirle a Camilo que los atienda contigo.', 'El grupo se queda a cenar. Camilo termina la noche más tranquilo.', 'Corregir juntos ayuda al cliente y al compañero.', 15, -5, -10],
      [1, '!p', 'Ofrecerles un postre de cortesía por la molestia.', 'Lo reciben bien, aunque siguen incómodos toda la cena.', 'El detalle suma, pero no resuelve lo que les incomoda.', 0, 0, 0],
      [0, '!c', 'Evitar esa mesa hasta que se calmen.', 'Nadie toma el pedido en media hora. Se levantan y se van.', 'Evitar a un cliente molesto confirma su mala experiencia.', -25, -10, 20],
    ]],
  },
  {
    l: ['Dos celebraciones', 'Los dos grupos cenaron bien y el equipo resolvió sin buscar culpables.'],
    p: ['Cena con disculpas', 'Los clientes se quedaron, pero la espera o la falta de coordinación se notaron.'],
    c: ['Mesas vacías', 'Un error de reserva terminó en clientes perdidos y un equipo dividido.'],
  });

caso('comercio', 'com-garantia', 'Una venta que no hace falta', 'dec', 3, 6,
  'Vendes electrodomésticos. Este mes hay un bono para el equipo que más seguros adicionales venda.',
  [['Doña Carmen', 'clienta'], ['Sergio', 'compañero con más ventas'], ['Paola', 'coordinadora']],
  {
    1: ['com', 'Doña Carmen quiere una nevera y trae el dinero justo. Te pregunta si el seguro adicional es obligatorio.', [
      [2, '2a', 'Decirle que es opcional y explicarle qué cubre la garantía normal.', 'Doña Carmen compra la nevera y decide pensar lo del seguro.', 'La información completa le permite decidir con libertad.', 15, 0, -10],
      [1, '2a', 'Decirle que es opcional, pero que casi todo el mundo lo lleva.', 'Duda un poco y al final no lo compra. Se va con cierta desconfianza.', 'No mentiste, aunque la presión se notó.', -5, 0, 5],
      [0, '2b', 'Decirle que sin el seguro no puedes garantizarle nada si la nevera falla después de unos meses.', 'Doña Carmen lo compra y se queda sin dinero para el transporte.', 'Es falso: la garantía legal existe aunque no compre el seguro.', -20, 5, 30],
    ]],
    '2a': ['equ', 'Sergio te dice al oído: «Así no llegamos al bono. Agrégaselo a la factura, nadie la lee».', [
      [2, '3a', 'Decirle que no lo harás y proponerle otra forma de llegar a la meta.', 'Sergio se molesta, pero te escucha. Tiene una lista de clientes con equipos antiguos.', 'Puedes negarte a una trampa y seguir aportando al equipo.', 10, -5, -15],
      [1, '3a', 'Decirle que cada quien vende a su manera: que lo haga él si quiere, pero que tú no lo harás.', 'Sergio no insiste contigo. Te quedas pensando en sus otras ventas.', 'Cuidas tu conducta, pero dejas pasar algo que afecta a otros clientes.', 0, 0, 15],
      [0, '3b', 'Agregarlo solo esta vez, para no fallarle al equipo.', 'La factura sale con el seguro. Doña Carmen firma sin mirar.', 'Cobrar algo que la persona no aceptó es un engaño, aunque sea una vez.', -20, 5, 35],
    ]],
    '2b': ['dec', 'Doña Carmen cuenta en la salida que no tiene cómo llevar la nevera. La alcanzas a oír.', [
      [2, '3b', 'Alcanzarla, aclararle que el seguro es opcional y ofrecerle anularlo.', 'Doña Carmen se sorprende. Acepta anularlo y te pregunta por qué no se lo dijiste.', 'Corregir a tiempo repara buena parte del daño.', 5, -10, -20],
      [1, '3b', 'Buscarle un transporte más barato.', 'Consigue llevársela, pero sigue pagando un seguro que no quería.', 'La ayuda es real, aunque no corrige el engaño.', 5, -5, 5],
      [0, '!c', 'Seguir con el siguiente cliente; la venta ya está hecha.', 'Su hijo revisa la factura en casa. Vuelven al otro día con una queja formal.', 'Una venta con engaño se devuelve, casi siempre con intereses.', -30, 5, 30],
    ]],
    '3a': ['lid', 'En la reunión, Paola felicita a Sergio y pide que todos vendan como él. Tú sabes cómo lo logra.', [
      [2, '!l', 'Hablar con Paola en privado, contarle lo que Sergio te propuso y el riesgo que ves.', 'Paola revisa las ventas y cambia el bono: ahora cuenta que el cliente confirme el seguro.', 'Llevar el hecho a quien puede actuar protege a los clientes y al equipo.', 10, -5, -25],
      [1, '!p', 'Preguntar en la reunión, sin nombrar a nadie, si el cliente siempre debe firmar aparte por el seguro.', 'Paola dice que sí y sigue con otro tema. Sergio entiende el mensaje, por ahora.', 'La pregunta ayuda, pero nadie conoció el problema real.', 0, 0, 0],
      [0, '!p', 'Contarles a otros compañeros lo que hace Sergio.', 'El rumor llega a Sergio antes que a Paola. El ambiente se daña y nada cambia.', 'Un rumor hiere y no permite corregir.', -25, 0, 10],
    ]],
    '3b': ['com', 'Doña Carmen vuelve con la factura en la mano y pide una explicación. Paola está cerca.', [
      [2, '!p', 'Admitir que no se le explicó bien, anular el seguro y avisarle a Paola.', 'Recupera su dinero. Paola te llama la atención, pero reconoce que diste la cara.', 'Asumir la responsabilidad es la única forma de empezar a reparar.', 15, -10, -20],
      [1, '!p', 'Ofrecerle anular el seguro sin contar cómo ocurrió.', 'Acepta el dinero, pero dice que no volverá a comprar aquí.', 'Se corrigió el cobro, aunque ella se quedó sin una explicación.', -10, 0, 0],
      [0, '!c', 'Mostrarle que la factura tiene su firma.', 'Doña Carmen presenta el reclamo ante la autoridad de consumo. La tienda debe responder.', 'Una firma obtenida con engaño no convierte el cobro en justo.', -35, 0, 35],
    ]],
  },
  {
    l: ['Vender sin engañar', 'La clienta decidió con información y el equipo tiene ahora una meta más limpia.'],
    p: ['Corregido, no resuelto', 'La clienta no perdió su dinero, pero la presión que causó el problema sigue ahí.'],
    c: ['La meta costó la confianza', 'Se ganó un bono y se perdió una clienta, con un reclamo formal de por medio.'],
  });

caso('comercio', 'com-nuevo', 'Primer día en hora pico', 'lid', 1, 5,
  'Trabajas en una cafetería cerca de una universidad. Te pidieron acompañar a un compañero nuevo.',
  [['Julián', 'empieza hoy'], ['Marta', 'dueña'], ['Estudiantes', 'fila de las 10 de la mañana']],
  {
    1: ['lid', 'Faltan quince minutos para la hora pico. Julián te dice que nunca ha usado la máquina de café y que está nervioso.', [
      [2, '2a', 'Darle una sola tarea sencilla, mostrarle cómo se hace y verlo intentarlo.', 'Julián practica la entrega de pedidos dos veces. Le sale bien.', 'Una tarea a la medida permite aprender sin detener el servicio.', 15, -5, -10],
      [1, '2a', 'Explicarle rápido toda la carta, los precios y la máquina, para que esté listo para cualquier cosa.', 'Asiente a todo, pero retiene muy poco. Le quedan claras las entregas.', 'Mucha información junta, y con nervios, se olvida.', 0, -10, 5],
      [0, '2b', 'Decirle que mire y aprenda mientras tú atiendes.', 'Llega la fila. Julián se queda en medio del paso sin saber qué hacer.', 'Mirar no basta: sin un papel claro, se siente un estorbo.', -15, 0, 15],
    ]],
    '2a': ['com', 'A las 10 hay veinte personas. Julián entrega dos pedidos cambiados y una estudiante se queja.', [
      [2, '3a', 'Resolver con la estudiante y mostrarle a Julián cómo leer el nombre en el vaso.', 'La estudiante recibe su café. Julián no vuelve a equivocarse en la mañana.', 'Corregir con un dato concreto enseña más que un reclamo.', 15, -5, -10],
      [1, '3a', 'Hacer tú las entregas mientras baja la fila, para que no se equivoque más y pueda calmarse.', 'La fila avanza. Julián siente que perdió su oportunidad.', 'Salvaste el servicio, pero él dejó de aprender.', -5, 5, 0],
      [0, '3b', 'Decirle frente a la fila que ponga más atención.', 'Julián se bloquea y se le cae una bandeja.', 'Corregir en público aumenta los nervios y también los errores.', -25, -5, 15],
    ]],
    '2b': ['lid', 'Un cliente tropieza con Julián y se derrama un café. La fila ya llega a la puerta.', [
      [2, '3b', 'Reponer el café y darle a Julián un lugar y una tarea concreta.', 'Julián empieza a recoger mesas y se nota aliviado.', 'Nunca es tarde para dar una instrucción clara.', 10, -5, -10],
      [1, '3b', 'Pedirle que espere en la bodega mientras baja la fila.', 'El paso queda libre, pero Julián cree que lo van a despedir.', 'Ordena el espacio, aunque lo deja por fuera sin explicación.', -10, 5, 0],
      [0, '!c', 'Decirle que así no va a durar ni un día.', 'Julián se quita el delantal y se va. Quedas solo con toda la fila.', 'Humillar a quien empieza rompe el equipo cuando más se necesita.', -35, -15, 20],
    ]],
    '3a': ['com', 'La fila terminó. Marta te pregunta, delante de Julián, cómo le fue en su primer día.', [
      [2, '!l', 'Contar qué aprendió hoy, con un ejemplo, y acordar qué practicará mañana.', 'Julián sonríe y propone llegar antes para aprender la máquina.', 'Un reconocimiento concreto y un siguiente paso dan confianza.', 15, 0, -10],
      [1, '!p', 'Decir que le fue bien para ser el primer día.', 'Marta queda tranquila. Julián no sabe qué debe mejorar.', 'Es amable, pero muy general para que le sirva.', 0, 0, 0],
      [0, '!p', 'Decir que estuvo complicado: casi toda la hora pico te tocó a ti y él apenas pudo ayudar.', 'Julián baja la cabeza. Marta duda si dejarlo.', 'Destacar tu esfuerzo a costa del otro debilita al equipo.', -25, 0, 10],
    ]],
    '3b': ['equ', 'Julián está callado, limpiando la misma mesa. Te dice que quizá este trabajo no es para él.', [
      [2, '!p', 'Disculparte por no guiarlo bien y proponerle practicar juntos al cierre.', 'Julián acepta. Al final del día ya prepara tres bebidas.', 'Reconocer tu parte le muestra que el error no fue solo suyo.', 20, -5, -10],
      [1, '!p', 'Decirle que a todo el mundo le pasa al comienzo.', 'Se siente un poco mejor, pero sigue sin saber qué hacer distinto.', 'Animar ayuda; enseñar resuelve.', 5, 0, 0],
      [0, '!c', 'Responderle que lo piense bien antes de mañana.', 'Al día siguiente Julián no regresa. Marta te pregunta qué pasó.', 'Ante la duda de un compañero, la indiferencia decide por él.', -25, 0, 15],
    ]],
  },
  {
    l: ['Un compañero más', 'Julián terminó el día con una tarea dominada y ganas de volver.'],
    p: ['Un comienzo difícil', 'El servicio salió adelante, pero Julián se fue con más dudas que certezas.'],
    c: ['Una silla vacía', 'La cafetería perdió a alguien que solo necesitaba una guía clara.'],
  });
