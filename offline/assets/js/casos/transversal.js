caso('transversal', 'tra-opiniones', 'Dos opiniones sobre tu trabajo', 'com', 1, 5,
  'Presentas el avance de un proyecto de formación ante tu equipo.',
  [['Ana', 'le gustan las ideas nuevas'], ['Carlos', 'cuida cada detalle'], ['Instructora Vélez', 'evaluará el proyecto']],
  {
    1: ['com', 'Ana dice que tu avance es innovador. Carlos, que es poco práctico y no cumple lo que pidieron. Todos esperan tu respuesta.', [
      [2, '2a', 'Agradecer a los dos y pedirle a Carlos que señale qué requisito no se cumple.', 'Carlos abre la guía y muestra un punto que habías entendido mal.', 'Pedir un ejemplo convierte una crítica general en algo que puedes corregir.', 15, -5, -15],
      [1, '2a', 'Decir que lo vas a revisar después.', 'La reunión sigue. Carlos te busca al final y te muestra el punto que falta.', 'Evitas pelear, pero casi pierdes el dato más útil.', 0, -10, 5],
      [0, '2b', 'Explicar con argumentos por qué Carlos está equivocado y por qué tu avance sí es práctico.', 'Carlos cierra la guía. Ana lo contradice y terminan discutiendo ellos dos.', 'Defenderte antes de entender te deja sin la información que necesitas.', -20, -5, 15],
    ]],
    '2a': ['dec', 'El requisito es claro: falta una parte. Corregirlo obliga a quitar algo de lo que más le gustó a Ana.', [
      [2, '3a', 'Reunirte con Ana y Carlos para ver qué se conserva y qué se cambia.', 'Encuentran una versión más sencilla de la idea de Ana que sí cumple.', 'Quienes piensan distinto suelen ver partes distintas de la solución.', 15, -10, -15],
      [1, '3a', 'Hacer los cambios que dice Carlos y dejar por fuera la idea de Ana, para no arriesgar la nota.', 'El trabajo cumple. Ana se desanima y participa menos.', 'Resuelves el requisito, pero pierdes una buena idea y algo de confianza.', -10, 5, 0],
      [0, '3b', 'Entregarlo así y confiar en que la instructora no lo note.', 'La instructora lo nota en el primer minuto y pide una explicación.', 'Un problema conocido que se esconde vuelve en peor momento.', -15, 5, 30],
    ]],
    '2b': ['equ', 'Ana y Carlos ya no hablan del proyecto, sino de quién es más difícil para trabajar.', [
      [2, '3b', 'Pedir una pausa, reconocer que reaccionaste mal y volver a los requisitos.', 'El tono baja. Descubren que Carlos tenía razón en un punto.', 'Tu ejemplo permite que los demás también retrocedan.', 15, -10, -10],
      [1, '3b', 'Pedirle a la instructora que intervenga.', 'La instructora los calma, pero ahora sabe que el equipo tiene un conflicto.', 'Pedir ayuda es válido; aún no lo habían intentado entre ustedes.', 0, -10, 0],
      [0, '!c', 'Decir que harás el trabajo sin ellos.', 'Trabajas toda la noche. Entregas algo incompleto y el equipo se separa.', 'Aislarte elimina la discusión y también la ayuda.', -30, -20, 25],
    ]],
    '3a': ['lid', 'La instructora Vélez felicita el resultado y te pregunta cómo llegaste a esa idea.', [
      [2, '!l', 'Contar qué aportaron Ana y Carlos y cómo unieron sus ideas.', 'Los dos completan la explicación. La instructora destaca el trabajo en equipo.', 'Reconocer aportes concretos fortalece al equipo para lo que sigue.', 15, 0, -5],
      [1, '!p', 'Decir que fue un trabajo de todo el equipo y que cada persona puso su parte en el resultado.', 'La instructora asiente. Ana y Carlos esperaban un poco más.', 'Es justo, pero tan general que nadie se siente reconocido.', 0, 0, 0],
      [0, '!p', 'Explicar tu idea original, sin nombrarlos.', 'Carlos y Ana se miran. En el siguiente proyecto buscan otro equipo.', 'Quedarte con el mérito cuesta más de lo que parece.', -30, 0, 10],
    ]],
    '3b': ['com', 'La instructora Vélez señala la parte que falta y pregunta si el equipo lo sabía.', [
      [2, '!p', 'Decir que sí, asumir tu parte y pedir un plazo corto para corregir.', 'Les da dos días y una nota menor. El equipo se pone a trabajar.', 'La honestidad no borra el error, pero abre una segunda oportunidad.', 10, -10, -15],
      [1, '!p', 'Decir que lo van a corregir lo antes posible.', 'Acepta, aunque anota que evitaste responder la pregunta.', 'Ofreces una solución y dejas una duda sobre tu franqueza.', -5, -5, 0],
      [0, '!c', 'Decir que Carlos debía revisar eso.', 'Carlos muestra que lo advirtió desde el comienzo. Nadie sabe qué decir.', 'Culpar a quien avisó destruye tu credibilidad.', -40, 0, 25],
    ]],
  },
  {
    l: ['Dos miradas, una solución', 'La crítica mejoró el proyecto y el equipo quedó con ganas de seguir.'],
    p: ['Entregado, con lecciones', 'El proyecto avanzó, pero alguien se sintió poco escuchado o hubo que corregir tarde.'],
    c: ['Un equipo roto', 'La opinión incómoda tenía razón, y nadie quiso escucharla a tiempo.'],
  });

caso('transversal', 'tra-idea', 'Tu idea en 30 segundos', 'lid', 2, 5,
  'Llevas dos meses en una empresa. Encontraste una forma de ahorrar una hora diaria de papeleo.',
  [['Señora Irma', 'tu jefa'], ['Rubén', 'hace el papeleo hoy'], ['Equipo', 'cinco personas']],
  {
    1: ['com', 'Lo propones en la reunión del lunes. La señora Irma responde: «Ahora no hay tiempo para eso», y pasa a otro tema.', [
      [2, '2a', 'Aceptar por ahora y pedirle quince minutos esta semana para mostrarle los datos.', 'Te da un espacio el jueves. Tienes tres días para prepararte.', 'Elegir otro momento muestra respeto por su agenda y confianza en tu idea.', 10, -5, -5],
      [1, '2a', 'Enviarle esa misma tarde un correo con toda la propuesta, los pasos y las cuentas del ahorro.', 'Lee el comienzo y te escribe: «Mejor me lo cuentas el jueves».', 'Insistes de buena manera, aunque un texto largo tenía pocas opciones.', 0, -10, 0],
      [0, '2b', 'Insistir ahí mismo en que se está equivocando.', 'La reunión se congela. La señora Irma dice que hablarán después.', 'Contradecirla en público la obliga a defender su postura.', -25, -5, 15],
    ]],
    '2a': ['equ', 'Para calcular el ahorro necesitas los tiempos de Rubén. Él te pregunta: «¿Y si con eso ya no me necesitan?».', [
      [2, '3a', 'Contarle lo que buscas y pedirle que proponga en qué usaría esa hora.', 'Rubén tiene un listado de pendientes atrasados. Decide ayudarte.', 'Responder al temor de frente convierte a la persona afectada en aliada.', 20, -5, -15],
      [1, '3a', 'Decirle que no se preocupe, que eso no va a pasar.', 'Te da los tiempos, pero sigue intranquilo.', 'Lo tranquilizas sin tener cómo asegurarlo.', -5, 0, 5],
      [0, '3b', 'Calcular los tiempos por tu cuenta, sin decirle nada, para no preocuparlo antes de tiempo.', 'Tus números están mal. Rubén se entera por otra persona.', 'Estudiar el trabajo de alguien a sus espaldas genera rechazo y errores.', -25, 0, 25],
    ]],
    '2b': ['com', 'La señora Irma te llama a su oficina. Está seria.', [
      [2, '3b', 'Disculparte por el momento y la forma, y preguntarle cuándo podría escucharte.', 'Suspira y te da diez minutos el viernes.', 'Separar la idea de la forma en que la dijiste le da otra oportunidad.', 15, -5, -10],
      [1, '3b', 'Explicarle que solo querías ayudar.', 'Dice que lo entiende, pero que cuide las formas. Te escuchará «algún día».', 'La intención era buena; faltó reconocer el efecto.', 0, -5, 0],
      [0, '!c', 'Decirle que por eso aquí nada mejora.', 'La reunión dura un minuto. Tu idea queda enterrada y tu periodo de prueba, en duda.', 'Atacar a la empresa cierra la puerta que necesitas.', -40, 0, 25],
    ]],
    '3a': ['dec', 'Es jueves. La señora Irma mira el reloj: «Cuéntame, ¿qué necesitas?».', [
      [2, '!l', 'Mostrar el ahorro en una hoja y pedir una prueba de dos semanas con Rubén.', 'Acepta. Al terminar, Rubén mismo presenta los resultados.', 'Pedir algo pequeño y medible facilita un sí.', 15, 5, -20],
      [1, '!p', 'Explicar paso por paso todos los detalles del cambio, para que no le quede ninguna duda.', 'Le interesa, pero se acaba el tiempo. Queda pendiente para el próximo mes.', 'Mucho detalle y ningún pedido concreto aplazan la decisión.', 0, -15, 0],
      [0, '!p', 'Pedir que se aplique desde mañana en toda la oficina.', 'Dice que es muy arriesgado y prefiere esperar.', 'Un cambio grande sin prueba asusta a quien debe responder por él.', -10, 0, 15],
    ]],
    '3b': ['lid', 'Llega tu oportunidad de presentar, pero Rubén está molesto o tus datos no están completos.', [
      [2, '!p', 'Decir qué falta comprobar y proponer completarlo con la ayuda de Rubén.', 'La señora Irma valora la franqueza y les da otra semana.', 'Admitir los límites de tus datos te hace más creíble.', 15, -10, -15],
      [1, '!p', 'Presentar la idea sin mencionar las dudas.', 'Pregunta por los tiempos y no tienes cómo responder. Te pide volver después.', 'Las dudas ocultas aparecen con la primera pregunta.', -10, -10, 10],
      [0, '!c', 'Presentar cifras aproximadas como si fueran exactas.', 'Rubén las corrige delante de ella. Nadie vuelve a confiar en tus números.', 'Un dato inventado le quita valor a toda la idea.', -35, 0, 30],
    ]],
  },
  {
    l: ['Una idea en marcha', 'La prueba funcionó y Rubén la siente también como suya.'],
    p: ['Idea en espera', 'La propuesta sigue viva, aunque necesita mejores datos o un pedido más claro.'],
    c: ['Buena idea, mal camino', 'El ahorro era real, pero la forma de proponerlo cerró las puertas.'],
  });

caso('transversal', 'tra-companero', 'Algo le pasa a David', 'equ', 1, 5,
  'Trabajas en un equipo de cuatro personas con metas compartidas.',
  [['David', 'compañero de confianza'], ['Natalia', 'compañera'], ['Señor Quintero', 'líder del equipo']],
  {
    1: ['com', 'David siempre fue cuidadoso. Esta semana cometió tres errores, llega con ojeras y casi no habla. Natalia te dice que está cansada de corregirlo.', [
      [2, '2a', 'Buscarlo en privado, contarle lo que has notado y preguntarle cómo está.', 'David guarda silencio y luego te cuenta que su mamá está hospitalizada.', 'Hablar de lo que ves, sin juzgar, abre la puerta para que cuente si quiere.', 20, -5, -10],
      [1, '2a', 'Corregir tú sus errores sin decirle nada y darle unos días, esperando a que mejore por su cuenta.', 'Al tercer día él lo nota, te da las gracias y te cuenta lo de su mamá.', 'Es un apoyo, pero sin conversación podía durar semanas.', 5, -15, 5],
      [0, '2b', 'Darle la razón a Natalia y comentarlo con los demás.', 'David entra justo cuando están hablando de él.', 'Hablar de alguien a sus espaldas le suma otra carga.', -30, 0, 15],
    ]],
    '2a': ['dec', 'David te pide que no le cuentes a nadie. Mañana tienen una entrega importante y él no ha dormido.', [
      [2, '3a', 'Respetar su reserva y animarlo a pedirle al líder un ajuste para mañana.', 'David decide hablar. Solo dirá que tiene una situación familiar.', 'Puedes cuidar su intimidad y también buscar una solución formal.', 15, -5, -15],
      [1, '3a', 'Ofrecerte a hacer su parte de la entrega sin que nadie sepa.', 'Trabajas hasta la madrugada. Por la mañana ambos están agotados y David decide hablar.', 'La generosidad es valiosa, pero no puedes sostenerla en secreto.', 5, -20, 10],
      [0, '3b', 'Contárselo solo a Natalia, en confianza, para que entienda la situación y deje de quejarse.', 'Natalia le escribe a David para darle ánimo. Él se da cuenta de que hablaste.', 'Aunque la intención sea buena, romper una confidencia hace daño.', -30, 0, 15],
    ]],
    '2b': ['com', 'David te mira y sale. Natalia dice: «Bueno, ya lo sabe».', [
      [2, '3b', 'Salir a buscarlo, disculparte y preguntarle cómo está.', 'David tarda en responder. Dice que no está pasando un buen momento en su casa.', 'Una disculpa pronta y sincera permite empezar a reparar.', 15, -5, -10],
      [1, '3b', 'Escribirle un mensaje de disculpa por la noche.', 'Responde con un «tranquilo». Al otro día sigue distante.', 'Te disculpas, aunque un mensaje se queda corto.', 0, 0, 0],
      [0, '!c', 'Seguir trabajando; alguien tenía que decírselo.', 'David falta dos días. El equipo pierde la entrega y él pide un traslado.', 'La indiferencia le confirma que está solo.', -35, -15, 25],
    ]],
    '3a': ['lid', 'El señor Quintero autoriza que David salga más temprano y pregunta cómo cubrirán su parte.', [
      [2, '!l', 'Proponer un reparto temporal entre todos, con fecha para revisarlo.', 'Cada persona toma una tarea. Natalia ofrece la más larga.', 'Un apoyo repartido y con plazo se puede sostener.', 15, 0, -15],
      [1, '!p', 'Ofrecerte a cubrirla sin ayuda el tiempo que haga falta, porque David haría lo mismo por ti.', 'Lo logras una semana. En la segunda, tus propias tareas se atrasan.', 'Ayudar no significa cargar con todo.', 5, -15, 10],
      [0, '!p', 'Decir que habrá que ver cómo se hace.', 'Nadie asume las tareas. David siente que su problema es una molestia.', 'La falta de un plan le devuelve el peso a quien necesitaba apoyo.', -15, -10, 15],
    ]],
    '3b': ['equ', 'La entrega es mañana y David sigue dolido. El señor Quintero pregunta si todo va bien.', [
      [2, '!p', 'Decir que el equipo necesita redistribuir tareas, sin exponer a David.', 'Quintero mueve una fecha. David te lo agradece con un gesto.', 'Puedes pedir ayuda para el equipo sin contar lo que no te corresponde.', 15, -5, -15],
      [1, '!p', 'Decir que sí y trabajar más para compensar.', 'La entrega sale justa. El ambiente sigue pesado.', 'Cumples por hoy; el equipo sigue igual.', 0, -15, 10],
      [0, '!c', 'Contarle que David tiene problemas en su casa.', 'Quintero lo menciona en la reunión. David no vuelve a confiar en ti.', 'Revelar algo personal sin permiso rompe la confianza del todo.', -40, 0, 20],
    ]],
  },
  {
    l: ['Un equipo que sostiene', 'David pudo acompañar a su familia y el equipo cumplió sin que nadie cargara con todo.'],
    p: ['Apoyo a medias', 'Se cumplió con el trabajo, pero el cuidado de David o del equipo quedó corto.'],
    c: ['Se fue en silencio', 'David necesitaba una conversación y encontró un comentario.'],
  });

caso('transversal', 'tra-urgencias', 'Todo es para ayer', 'dec', 2, 5,
  'Es tu tercer mes como auxiliar administrativo. Tu escritorio atiende a dos áreas.',
  [['Señor Beltrán', 'tu jefe directo'], ['Señora Pinto', 'jefa de otra área'], ['Mariana', 'compañera']],
  {
    1: ['dec', 'Tu jefe te pide un informe para las 4. Diez minutos después, la señora Pinto te pide preparar unos contratos, también para las 4. No alcanzas a hacer ambos.', [
      [2, '2a', 'Calcular cuánto tarda cada tarea y decirles a los dos que hay que elegir.', 'Se sorprenden: ninguno sabía de la tarea del otro. Preguntan cuál urge más.', 'Con los tiempos sobre la mesa, quienes deben decidir pueden hacerlo.', 15, -5, -15],
      [1, '2a', 'Preguntarle a tu jefe cuál va primero.', 'Tu jefe pide su informe. Todavía falta que la señora Pinto se entere.', 'Consultar es correcto, pero la otra persona sigue esperando.', 5, 0, 5],
      [0, '2b', 'Decir que sí a los dos: apenas llevas tres meses y, si te organizas bien, quizá alcances.', 'A las 3:30 llevas la mitad de cada tarea y dos errores en el informe.', 'Aceptar lo imposible solo aplaza la mala noticia.', -10, -25, 30],
    ]],
    '2a': ['com', 'Los contratos vencen hoy; el informe puede salir mañana temprano. Tu jefe no está convencido.', [
      [2, '3a', 'Explicarle qué pasa si vencen y proponer entregarle hoy un resumen del informe.', 'Tu jefe acepta: con el resumen puede preparar su reunión.', 'Mostrar la consecuencia y ofrecer una parte facilita el acuerdo.', 15, 5, -20],
      [1, '3a', 'Pedirle a la señora Pinto que hable ella con él.', 'Se ponen de acuerdo en veinte minutos, que ya no tienes.', 'Que acuerden entre ellos está bien; el tiempo corría para ti.', 0, -15, 0],
      [0, '3b', 'Hacer primero el informe, porque él es tu jefe directo y no conviene contradecirlo tan pronto.', 'El informe queda listo. A las 4:10 los contratos no han empezado a revisarse.', 'Evitar una conversación incómoda dejó pasar lo que sí vencía hoy.', -10, -15, 30],
    ]],
    '2b': ['equ', 'Son las 3:30. Mariana ve tu cara y te pregunta si necesitas ayuda.', [
      [2, '3b', 'Decirle que sí, repartir una parte clara y avisar a los dos jefes del retraso.', 'Mariana revisa los contratos. Los jefes no están felices, pero se organizan.', 'Pedir ayuda a tiempo y avisar limita el daño.', 10, 5, -20],
      [1, '3b', 'Aceptar su ayuda sin avisarles a los jefes.', 'Avanzan más rápido, pero a las 4 ambos llegan a recoger algo que no está listo.', 'La ayuda sirve; faltó preparar a quienes esperaban.', -5, 5, 5],
      [0, '!c', 'Decirle que todo está bajo control.', 'A las 4 no hay informe ni contratos. Uno vence y la empresa paga una multa.', 'Ocultar que no alcanzas les quita a los demás la opción de ayudar.', -30, -20, 40],
    ]],
    '3a': ['lid', 'Los contratos salieron a tiempo. Mariana te cuenta que a ella le pasa lo mismo cada semana.', [
      [2, '!l', 'Proponerles a los dos jefes un tablero compartido con tareas, fechas y tiempos.', 'Prueban el tablero. A la semana, ellos mismos ajustan sus pedidos.', 'Hacer visible la carga evita que cada urgencia sea una sorpresa.', 15, 5, -20],
      [1, '!p', 'Acordar con Mariana cubrirse entre las dos áreas cada vez que a alguna le llegue mucho trabajo.', 'Se ayudan bien, pero las urgencias dobles siguen llegando.', 'El apoyo mutuo alivia, aunque no corrige el origen.', 5, 0, 5],
      [0, '!p', 'Decirle que aprenda a decir que no.', 'Mariana se queda callada. La semana siguiente vuelve a quedarse hasta tarde.', 'Un consejo no basta cuando el problema es de organización.', -15, 0, 10],
    ]],
    '3b': ['com', 'Se cumplió la hora y al menos una tarea no está. La señora Pinto y tu jefe están frente a tu escritorio.', [
      [2, '!p', 'Reconocer que debiste avisar antes y darles una hora real para lo que falta.', 'Hay molestia, pero la nueva hora se cumple.', 'Asumir el error y dar un dato confiable permite reorganizarse.', 10, -5, -15],
      [1, '!p', 'Explicarles que los dos pidieron lo mismo a la vez.', 'Empiezan a discutir entre ellos. Tú sigues trabajando en silencio.', 'Es cierto, pero llega tarde y sin una solución.', -10, -5, 5],
      [0, '!c', 'Decir que no te explicaron bien cuál era la fecha.', 'Los dos mensajes decían «para las 4». Queda en duda tu palabra.', 'Una excusa fácil de comprobar cuesta más que el retraso.', -35, 0, 25],
    ]],
  },
  {
    l: ['Prioridades claras', 'Lo urgente salió a tiempo y las dos áreas ven ahora la carga completa.'],
    p: ['Se resolvió por hoy', 'Las tareas salieron, con retrasos o con un sistema que volverá a fallar.'],
    c: ['Nadie supo a tiempo', 'El trabajo era mucho. El silencio fue lo que lo volvió un problema.'],
  });
