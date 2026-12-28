/* Formato de cada decisión: [calidad, sigue, opción, consecuencia, por qué, confianza, tiempo, riesgo].
   Calidad: 2 acertada, 1 aceptable, 0 desacertada. «!l», «!p» y «!c» son los finales. */
caso('salud', 'sal-turno', 'La entrega de turno', 'com', 1, 6,
  'Haces tu práctica como auxiliar de enfermería. Son las 7 de la noche y recibes el turno de hospitalización.',
  [['Rosa', 'auxiliar que sale'], ['Don Hernán', 'paciente de la cama 12'], ['Jefe Patricia', 'enfermera a cargo']],
  {
    1: ['com', 'Rosa te entrega seis pacientes en dos minutos, con el bolso ya puesto. De la cama 12 solo dice: «Todo igual». En la hoja ves un tachón en la casilla de alergias.', [
      [2, '2a', 'Pedirle un minuto más y preguntar por el tachón de la cama 12.', 'Rosa se detiene. Recuerda que la familia mencionó una alergia y que no alcanzó a confirmarla.', 'Una entrega sirve para aclarar dudas mientras la otra persona sigue ahí.', 10, -5, -15],
      [1, '2a', 'Dejarla ir y revisar tú la historia clínica de la cama 12.', 'Encuentras la nota de ingreso, pero tardas en entenderla. Rosa te aclara el resto por teléfono.', 'Verificar está bien, aunque preguntar a tiempo era más rápido y seguro.', 0, -15, -5],
      [0, '2b', 'Recibir el turno así: Rosa tiene experiencia y, si fuera importante, ya lo habría dicho.', 'Rosa se va. Más tarde, don Hernán te pregunta si ya saben de su alergia.', 'Suponer que todo está bien traslada el riesgo al paciente.', -10, 5, 20],
    ]],
    '2a': ['dec', 'La alergia sería a un medicamento, pero no está confirmada en la historia. A las 8 le corresponde una dosis a don Hernán.', [
      [2, '3a', 'Avisar a la jefe Patricia antes de la dosis y contarle qué falta confirmar.', 'Patricia suspende la dosis mientras verifica. Te pide acompañarla a hablar con la familia.', 'Quien está a cargo puede decidir si recibe la duda antes, no después.', 10, -5, -15],
      [1, '3a', 'Preguntarle a don Hernán y anotar en la hoja lo que responda.', 'Don Hernán confirma la alergia. Patricia ve la nota por casualidad, justo a tiempo.', 'Escuchar al paciente ayuda, pero un dato crítico también se comunica en persona.', 0, 0, 0],
      [0, '3b', 'Esperar a que el médico pase la ronda, porque es quien puede resolver una duda sobre medicamentos.', 'La ronda se retrasa. A las 8 el medicamento ya está preparado y nadie más conoce la duda.', 'Callar una duda deja al equipo decidiendo sin información.', -10, -10, 20],
    ]],
    '2b': ['com', 'No habías visto nada en la hoja. Faltan veinte minutos para la dosis de las 8 y don Hernán está intranquilo.', [
      [2, '3b', 'Decirle que lo vas a verificar ya y avisar a la jefe Patricia.', 'Don Hernán se calma un poco. Patricia detiene la dosis y pregunta por qué no se supo antes.', 'Reconocer lo que no sabes y actuar rápido evita que el error avance.', 5, -5, -15],
      [1, '3b', 'Llamar a Rosa hasta que conteste y te explique.', 'Rosa contesta al cuarto intento. Aclaras la duda con muy poco margen.', 'Buscar el dato es correcto, pero la persona a cargo debía saberlo primero.', -5, -15, 0],
      [0, '!c', 'Decirle que esté tranquilo, que todo aparece en la hoja.', 'Don Hernán confía en ti. Nadie revisa y el medicamento queda listo para administrarse.', 'Tranquilizar con un dato falso es más peligroso que admitir la duda.', -20, 0, 30],
    ]],
    '3a': ['equ', 'La alergia queda confirmada y registrada. Patricia te pregunta cómo evitar que pase otra vez.', [
      [2, '!l', 'Proponer que la entrega siga una lista corta: alergias, pendientes y dudas.', 'Patricia prueba la lista esa misma semana. Rosa agrega dos puntos que a ti no se te ocurrieron.', 'Cambiar el proceso protege a todos sin señalar a nadie.', 15, 0, -15],
      [1, '!p', 'Decir que en tus próximas entregas vas a revisar con más cuidado cada una de las casillas.', 'Patricia lo agradece, pero en el turno siguiente otra entrega vuelve a quedar corta.', 'El cuidado personal ayuda; un proceso claro funciona aunque alguien tenga prisa.', 5, 0, 0],
      [0, '!p', 'Contarle que Rosa siempre entrega con afán.', 'Rosa se entera. Las entregas siguientes son más tensas y nadie propone una mejora.', 'Señalar a una persona cierra la conversación que el equipo necesita.', -20, 0, 5],
    ]],
    '3b': ['com', 'La dosis se detuvo a último momento. La hija de don Hernán escuchó la discusión y pide una explicación.', [
      [2, '!p', 'Pedirle a la jefe Patricia que te acompañe a hablar con la hija y contarle lo ocurrido.', 'La hija se molesta, pero agradece la franqueza. El caso queda reportado para revisión.', 'Explicar con honestidad y con quien corresponde ayuda a recuperar la confianza.', 10, -5, -10],
      [1, '!p', 'Decirle que ya está solucionado y que no hubo ningún daño.', 'La hija se va con dudas y al día siguiente presenta una queja.', 'Es cierto, pero incompleto: ella necesita saber qué cambió.', -5, 0, 0],
      [0, '!c', 'Explicarle que el dato se perdió en la entrega del turno anterior y que ustedes lo corrigieron.', 'La hija pierde la confianza en todo el servicio y pide el traslado de su papá.', 'Para la familia son un solo equipo; repartir culpas no la protege.', -25, 0, 10],
    ]],
  },
  {
    l: ['Entrega segura', 'La alergia quedó registrada antes de la dosis y el servicio tiene ahora una lista de entrega.'],
    p: ['Se evitó el daño', 'Don Hernán está bien, pero el equipo quedó expuesto a que vuelva a pasar.'],
    c: ['La alerta llegó tarde', 'La duda nunca llegó a quien debía resolverla. Se perdió la confianza y el paciente corrió un riesgo evitable.'],
  });

caso('salud', 'sal-espera', 'Tres horas en la sala', 'com', 1, 5,
  'Apoyas la orientación al usuario en urgencias. Hay cuarenta personas en la sala y un solo consultorio atendiendo.',
  [['Marcela', 'mamá de Samuel, de 6 años'], ['Doctor Ruiz', 'médico de turno'], ['Wilson', 'vigilante']],
  {
    1: ['com', 'Marcela golpea el mostrador: lleva tres horas y acaban de llamar a alguien que llegó después. Samuel está recostado en sus piernas.', [
      [2, '2a', 'Salir del mostrador, preguntarle cómo está Samuel y escucharla completa.', 'Marcela baja la voz. Te cuenta que la fiebre subió desde que los clasificaron.', 'Escuchar primero calma y además trae información que nadie tenía.', 15, -5, -10],
      [1, '2a', 'Explicarle con amabilidad que el orden depende de la gravedad de cada paciente y no de la llegada.', 'Entiende la regla, pero siente que no preguntaste por su hijo. Aun así, te dice que la fiebre subió.', 'La explicación es correcta; llega mejor después de escuchar.', 0, 0, 0],
      [0, '2b', 'Pedirle que se calme, porque hay más personas esperando.', 'Marcela grita más fuerte. Otras personas empiezan a reclamar también.', 'Pedir calma sin atender el motivo suele aumentar el enojo.', -15, -5, 10],
    ]],
    '2a': ['dec', 'Samuel se ve más decaído que al llegar. Tú no puedes valorarlo, y el doctor Ruiz está en consulta.', [
      [2, '3a', 'Avisar ya al personal de clasificación que el niño cambió y pedir que lo valoren de nuevo.', 'Lo revisan en pocos minutos y cambian su prioridad.', 'Un cambio en el estado del paciente se informa de inmediato a quien puede valorarlo.', 10, -5, -20],
      [1, '3a', 'Ubicarlos en una silla cómoda y revisar cómo sigue en un rato.', 'Marcela agradece el gesto. Diez minutos después ella misma insiste y entonces lo valoran.', 'El gesto ayuda, pero la señal de alarma no debía esperar.', 5, -10, 5],
      [0, '3b', 'Decirle que a esa edad la fiebre es normal y que ya casi les corresponde el turno.', 'Marcela duda de ti y busca a otra persona. Se pierde un tiempo valioso.', 'Dar una opinión clínica que no te corresponde puede retrasar la atención.', -20, -10, 25],
    ]],
    '2b': ['lid', 'Cinco personas rodean el mostrador. Wilson, el vigilante, pregunta si saca a Marcela.', [
      [2, '3b', 'Decirle a Wilson que no hace falta y hablar con Marcela a un lado.', 'El grupo se dispersa. Marcela te cuenta que la fiebre de Samuel subió.', 'Bajar la presión y ofrecer un espacio aparte permite entender el problema.', 5, -5, -10],
      [1, '3b', 'Anunciar a toda la sala el tiempo de espera aproximado.', 'Algunas personas se sientan. Marcela sigue preocupada, porque eso no responde su caso.', 'Informar a todos ayuda, pero había una situación particular sin atender.', 5, -5, 5],
      [0, '!c', 'Pedirle a Wilson que la acompañe a la salida.', 'Marcela se va con Samuel sin que lo valoren. Alguien graba la escena.', 'Sacar a una mamá con un niño enfermo rompe el deber de cuidado.', -30, 0, 35],
    ]],
    '3a': ['com', 'Ya valoran a Samuel. En la sala, otras personas te miran: también quieren saber cuánto falta.', [
      [2, '!l', 'Explicar a la sala cómo se asignan los turnos y qué hacer si alguien empeora.', 'Dos personas reportan cambios en sus familiares. El ambiente se tranquiliza.', 'La información clara reduce la angustia y ayuda a detectar otros casos.', 15, -5, -15],
      [1, '!p', 'Responder a cada persona que se acerque a preguntar.', 'Repites lo mismo quince veces. Varias personas no se atreven a preguntar.', 'Atender uno a uno es amable, pero deja a muchos sin información.', 5, -15, 0],
      [0, '!p', 'Volver al mostrador: el caso urgente ya está resuelto y todavía hay registros pendientes.', 'Diez minutos después hay otro reclamo por el mismo motivo.', 'La causa del reclamo era la falta de información, y sigue ahí.', -10, 0, 10],
    ]],
    '3b': ['com', 'Por fin valoran a Samuel, más tarde de lo debido. Marcela te dice: «Se los dije desde el principio».', [
      [2, '!p', 'Reconocer que tenía razón y explicarle cómo dejar constancia de lo ocurrido.', 'Marcela respira. Presenta la queja y anota que alguien por fin la escuchó.', 'Reconocer el error y facilitar el reclamo muestra respeto.', 15, -5, -5],
      [1, '!p', 'Decirle que lo importante es que ya lo están atendiendo.', 'Marcela no responde. Sigue molesta, pero se concentra en su hijo.', 'Pasar la página muy rápido hace sentir que su reclamo no importó.', -5, 0, 0],
      [0, '!c', 'Recordarle que con gritos no se logra nada.', 'Marcela rompe a llorar. La situación termina en una queja formal contra el servicio.', 'Culpar a quien pidió ayuda agrava el daño.', -25, 0, 10],
    ]],
  },
  {
    l: ['Una sala informada', 'Samuel recibió atención a tiempo y las demás personas saben ahora qué hacer si algo cambia.'],
    p: ['Atendido, con tensión', 'Samuel fue valorado, pero la sala sigue sin información o Marcela se va con la confianza herida.'],
    c: ['Nadie escuchó', 'La señal de alarma quedó escondida detrás del enojo. El servicio falló en lo más básico.'],
  });

caso('salud', 'sal-muestras', 'Dos personas, un mismo nombre', 'dec', 2, 6,
  'Estás en el laboratorio clínico de un hospital. Recibes, rotulas y organizas las muestras de la mañana.',
  [['Lina', 'compañera que toma las muestras'], ['Bacterióloga Inés', 'coordinadora'], ['José Martínez', 'nombre de dos pacientes']],
  {
    1: ['dec', 'Recibes dos tubos con la etiqueta «José Martínez». Ninguno tiene número de documento. Afuera hay veinte personas en fila.', [
      [2, '2a', 'Separar los dos tubos y no procesarlos hasta confirmar de quién es cada uno.', 'La fila avanza un poco más lento, pero ningún resultado sale con duda.', 'Si no sabes de quién es una muestra, el resultado puede dañar a dos personas.', 5, -10, -20],
      [1, '2a', 'Marcar los tubos como 1 y 2 según el orden en que llegaron.', 'Luego notas que el orden no demuestra nada, y decides detenerlos.', 'Ordenar no equivale a identificar; al menos evitaste mezclarlos.', 0, -5, 0],
      [0, '2b', 'Procesarlos de una vez para no atrasar la fila y resolver la duda cuando salgan los resultados.', 'Los resultados son muy distintos y nadie puede decir a quién pertenece cada uno.', 'Un resultado sin dueño seguro no sirve y puede causar un tratamiento equivocado.', -10, 5, 25],
    ]],
    '2a': ['com', 'Lina recuerda que ambos pacientes siguen en el edificio. Le preocupa que se enteren de que faltó el documento en el rótulo.', [
      [2, '3a', 'Decirle que lo primero es ubicarlos y que después lo reportan juntos.', 'Lina se tranquiliza y encuentra a los dos en la cafetería.', 'Atender primero el riesgo, sin ocultarlo, permite actuar con calma.', 15, -5, -10],
      [1, '3a', 'Encargarte tú de buscar a los dos pacientes y dejar que ella siga con la fila sin más presión.', 'Los encuentras, aunque Lina sigue preocupada y casi repite el error.', 'Resolviste la urgencia, pero faltó hablar de lo que pasó.', 0, -10, 0],
      [0, '3b', 'Acordar con ella rotularlos según lo que recuerda.', 'Lina señala uno de los tubos, sin mucha seguridad. Los rotulan así.', 'La memoria no reemplaza la verificación, y menos con presión.', -5, 5, 30],
    ]],
    '2b': ['com', 'Tienes dos resultados y ningún dueño seguro. Un médico llama a pedir el de «José Martínez».', [
      [2, '3b', 'Decirle que hay una duda de identificación y que el resultado no es válido aún.', 'Al médico no le gusta la demora, pero espera antes de decidir.', 'Avisar que un dato no es confiable evita una mala decisión clínica.', 5, -10, -15],
      [1, '3b', 'Pedirle que llame más tarde porque hay congestión.', 'Ganas tiempo, pero el médico no sabe que existe un problema.', 'Una verdad a medias deja a otra persona planeando con información falsa.', -5, -10, 5],
      [0, '!c', 'Darle el resultado que parece coincidir con su paciente.', 'El médico inicia un tratamiento con el resultado de otra persona.', 'Adivinar en salud pone en peligro a dos personas al mismo tiempo.', -25, 5, 40],
    ]],
    '3a': ['equ', 'Ambos pacientes aceptan una nueva toma. La bacterióloga Inés pregunta qué pasó.', [
      [2, '!l', 'Contarle los hechos con Lina y proponer verificar dos datos en cada toma.', 'Inés registra el caso y adopta la doble verificación desde esa tarde.', 'Reportar sin ocultar ni acusar convierte un error en una mejora.', 15, 0, -20],
      [1, '!p', 'Decirle que hubo una confusión con dos nombres iguales y que ya quedó corregida sin afectar a nadie.', 'Inés sigue con su trabajo. A la semana aparece otra muestra sin documento.', 'Se corrigió el caso, pero la causa quedó sin registrar.', 0, 5, 10],
      [0, '!p', 'Explicarle que Lina no rotuló bien los tubos.', 'Lina deja de hablarte. En adelante, nadie quiere contar sus errores.', 'Cuando reportar significa acusar, los errores se esconden.', -20, 0, 10],
    ]],
    '3b': ['dec', 'La duda sigue abierta y ya pasó el mediodía. Inés revisa los registros y te pregunta por esos dos tubos.', [
      [2, '!p', 'Contarle todo, anular los resultados y pedir una nueva toma.', 'Los pacientes deben volver. Es incómodo, pero nadie recibe un dato equivocado.', 'Corregir tarde es mejor que dejar circular un dato falso.', 10, -15, -20],
      [1, '!p', 'Pedirle ayuda para averiguar cuál tubo es de cada quien.', 'Inés decide anularlos y te explica por qué no había forma de saberlo.', 'Pedir ayuda está bien; la salida segura era repetir la toma.', 0, -10, -5],
      [0, '!c', 'Decirle que ya los verificaste y que están correctos.', 'Un resultado cambiado sale del laboratorio con tu firma.', 'Afirmar algo que no verificaste convierte un error en una falta grave.', -30, 5, 40],
    ]],
  },
  {
    l: ['Cada muestra con su dueño', 'Los dos pacientes tienen un resultado confiable y el laboratorio verifica ahora dos datos.'],
    p: ['Corregido a medias', 'Ningún paciente recibió un dato equivocado, pero hubo demoras o la causa sigue sin resolver.'],
    c: ['Un resultado equivocado', 'Un dato sin verificar salió del laboratorio y alguien tomó decisiones con él.'],
  });

caso('salud', 'sal-turnocorto', 'Falta una persona', 'lid', 3, 7,
  'Eres auxiliar en un hogar para personas mayores. Hoy coordinas la mañana porque la encargada está de permiso.',
  [['Yamile', 'auxiliar con más experiencia'], ['Kevin', 'auxiliar nuevo'], ['Doña Elvira', 'residente con movilidad reducida']],
  {
    1: ['lid', 'Una compañera avisa que no llega. Quedan tres personas para dieciocho residentes, y a las 8 hay baños, desayunos y medicamentos.', [
      [2, '2a', 'Reunir al equipo cinco minutos y decidir qué va primero y qué puede esperar.', 'Acuerdan empezar por medicamentos y desayunos. Los baños no urgentes pasan a la tarde.', 'Con menos manos, priorizar entre todos evita que lo esencial se olvide.', 15, -5, -15],
      [1, '2a', 'Repartir tú las tareas por escrito para que cada persona sepa qué hacer y no se pierda tiempo.', 'El plan sirve, pero Yamile nota que dejaste a Kevin con lo más difícil y pide cambiarlo.', 'Organizar rápido ayuda; consultar evita errores que tú no ves.', -5, 5, 0],
      [0, '2b', 'Pedirles que hagan lo de siempre, pero más rápido.', 'Todos corren. A las 9 nadie sabe qué residentes ya desayunaron.', 'Acelerar sin cambiar el plan aumenta los errores.', -15, -5, 25],
    ]],
    '2a': ['dec', 'Kevin va a trasladar a doña Elvira de la cama a la silla sin ayuda. El protocolo pide dos personas, pero todas están ocupadas.', [
      [2, '3a', 'Detener el traslado y ayudarle tú, aunque se atrase el desayuno.', 'Doña Elvira queda bien sentada. El desayuno sale diez minutos tarde y nadie se queja.', 'Un retraso se recupera; una caída, no siempre.', 10, -10, -20],
      [1, '3a', 'Pedirle que espere hasta que Yamile se desocupe.', 'Doña Elvira espera incómoda un buen rato, pero el traslado se hace bien.', 'Es seguro, aunque la residente cargó con la demora.', 0, -15, -10],
      [0, '3b', 'Dejar que lo haga despacio y con cuidado: el resto del equipo está ocupado y faltan desayunos.', 'Doña Elvira se resbala un poco. Kevin alcanza a sostenerla y ambos se asustan.', 'La falta de personal no reduce el riesgo que el protocolo quiere evitar.', -15, 5, 30],
    ]],
    '2b': ['com', 'Yamile te dice, molesta: «Así no se puede trabajar». Kevin no sabe si un residente ya recibió su medicamento.', [
      [2, '3b', 'Parar un momento, aclarar primero el medicamento y rehacer el plan con ellos.', 'Confirman en el registro que no lo recibió. El equipo retoma con un orden claro.', 'Reconocer que el plan no funciona evita un error mayor.', 10, -10, -15],
      [1, '3b', 'Aclarar tú lo del medicamento y pedirle paciencia a Yamile.', 'El dato se resuelve, pero Yamile sigue trabajando con disgusto.', 'Atendiste lo urgente y dejaste sin escuchar una alerta válida.', -5, -5, -5],
      [0, '!c', 'Decirle a Kevin que se lo dé por si acaso.', 'El residente ya lo había recibido. Hay que vigilarlo el resto del día y avisar a su familia.', 'Un medicamento nunca se repite «por si acaso».', -25, 0, 40],
    ]],
    '3a': ['com', 'La mañana termina bien. La encargada llama para saber cómo va todo.', [
      [2, '!l', 'Contarle qué se hizo, qué quedó pendiente y pedir un plan para ausencias.', 'Consigue apoyo para la tarde y crea una lista de reemplazos.', 'Informar lo que falta permite recibir ayuda y mejorar.', 10, 0, -15],
      [1, '!p', 'Decirle que hubo una ausencia, pero que todo quedó bajo control.', 'La encargada se tranquiliza y no envía apoyo. La tarde resulta muy pesada.', 'Minimizar las dificultades deja al equipo sin respaldo.', -5, 0, 10],
      [0, '!p', 'Decirle que la mañana fue muy dura, pero que tú lograste sacar adelante a los dieciocho residentes.', 'Yamile y Kevin se enteran. En la siguiente ausencia, nadie ofrece ayuda.', 'Liderar también es reconocer el trabajo de los demás.', -20, 0, 0],
    ]],
    '3b': ['lid', 'El equipo está agotado y hubo un susto. Kevin te pregunta si tiene que reportarlo.', [
      [2, '!p', 'Decirle que sí, ayudarle a escribirlo y asumir que el plan falló.', 'El reporte muestra la falta de personal. Kevin siente que no está solo.', 'Reportar un susto evita que la próxima vez sea un accidente.', 15, -10, -15],
      [1, '!p', 'Decirle que hablarán con la encargada cuando regrese.', 'El tema se conversa tres días después, ya con pocos detalles.', 'La intención es buena, pero lo que no se registra se pierde.', 0, 0, 5],
      [0, '!c', 'Decirle que no, porque al final no pasó nada.', 'Dos días después ocurre lo mismo con otra residente, y esta vez hay una lesión.', 'Ocultar un casi accidente quita la oportunidad de prevenirlo.', -20, 5, 35],
    ]],
  },
  {
    l: ['Lo esencial, bien hecho', 'Los residentes estuvieron seguros y el hogar cuenta ahora con un plan para las ausencias.'],
    p: ['Se cumplió con desgaste', 'La mañana salió adelante, pero el equipo terminó cansado y el problema de fondo sigue.'],
    c: ['La prisa ganó', 'Se saltaron pasos de seguridad y una persona residente pagó las consecuencias.'],
  });

caso('salud', 'sal-foto', 'La foto del grupo', 'equ', 2, 6,
  'Trabajas en la recepción de una clínica odontológica. El equipo tiene un grupo de mensajes para coordinar turnos.',
  [['Tatiana', 'auxiliar de odontología'], ['Doctora Peña', 'odontóloga y dueña'], ['Señor Aldana', 'paciente']],
  {
    1: ['equ', 'Tatiana envía al grupo una foto del señor Aldana en la silla, con un chiste. Varias personas responden con risas. En la foto se le ve la cara.', [
      [2, '2a', 'Escribirle a Tatiana en privado y pedirle que borre la foto por respeto al paciente.', 'Se sorprende: no lo había pensado así. Te pregunta qué debe hacer.', 'Hablar en privado protege al paciente y le permite corregir sin vergüenza.', 10, 0, -10],
      [1, '2a', 'Escribir en el grupo que las fotos de pacientes no se comparten.', 'La foto se borra, pero Tatiana se siente expuesta frente a todos.', 'El mensaje es correcto; en público resultó más duro de lo necesario.', -5, 5, -5],
      [0, '2b', 'No responder: es un grupo interno, la foto se perderá entre los mensajes y no quieres problemas.', 'Al día siguiente la foto aparece en el estado de otra compañera.', 'Una imagen compartida deja de estar bajo control, aunque el grupo sea pequeño.', -10, 0, 25],
    ]],
    '2a': ['dec', 'Tatiana borró la foto. No sabe si alguien la guardó o la reenvió, y te pide que no se lo cuentes a nadie.', [
      [2, '3a', 'Animarla a contárselo a la doctora hoy y ofrecerte a acompañarla.', 'Tatiana acepta, con nervios. La doctora agradece saberlo antes de que crezca.', 'La clínica solo puede proteger al paciente si conoce lo que pasó.', 10, -5, -15],
      [1, '3a', 'Pedirle que pregunte en el grupo si alguien guardó la foto.', 'Una persona la había reenviado. Ahora es claro que deben avisarle a la doctora.', 'Averiguar ayuda, aunque la responsable debía saberlo desde el inicio.', 0, -5, 0],
      [0, '3b', 'Prometerle silencio: ya borró la foto, se nota arrepentida y contarlo solo le haría daño.', 'Esa tarde el señor Aldana llama: un conocido le mostró la foto.', 'Guardar el secreto protege a la compañera, pero deja solo al paciente.', -10, 0, 25],
    ]],
    '2b': ['com', 'La foto ya salió del grupo. El señor Aldana tiene cita mañana.', [
      [2, '3b', 'Avisar de inmediato a la doctora Peña y contarle lo que viste.', 'La doctora pide borrar la foto en todas partes. Te pregunta por qué no avisaste ayer.', 'Avisar tarde sigue siendo mejor que esperar a que el paciente se entere.', 5, -5, -15],
      [1, '3b', 'Pedirle a la compañera que quite el estado.', 'Lo quita, pero ya lo vieron cuarenta personas y la doctora no lo sabe.', 'Reduce el alcance, aunque la clínica sigue sin poder responder.', 0, 0, 0],
      [0, '!c', 'Cambiarle la cita para que no coincida con Tatiana.', 'El señor Aldana ya vio la foto. Llega con un abogado y descubre el cambio de cita.', 'Mover la cita para esconder el hecho empeora la falta.', -25, 0, 35],
    ]],
    '3a': ['lid', 'La doctora Peña les pregunta cómo manejar el tema con el equipo y con el paciente.', [
      [2, '!l', 'Proponer que se le informe al señor Aldana y acordar una regla sobre fotos.', 'El paciente agradece la honestidad. El equipo firma un acuerdo sencillo.', 'Decir la verdad y acordar una regla cuida al paciente y al equipo.', 15, -5, -20],
      [1, '!p', 'Proponer una regla sobre fotos y no mencionar el caso al paciente.', 'La regla ayuda. Meses después, el señor Aldana se entera por otra persona.', 'Prevenir es bueno, pero él tenía derecho a saberlo.', 0, 5, 15],
      [0, '!p', 'Proponer que se cierre el grupo de mensajes.', 'El equipo crea otro grupo sin la doctora, y sin reglas.', 'Prohibir la herramienta no cambia el comportamiento.', -10, 0, 10],
    ]],
    '3b': ['com', 'El señor Aldana está en la recepción, muy molesto. La doctora está atendiendo y tú eres quien lo recibe.', [
      [2, '!p', 'Llevarlo a un lugar privado, reconocer que no debió pasar y llamar a la doctora.', 'Sigue molesto, pero acepta esperar y escuchar una disculpa formal.', 'Un espacio privado y un reconocimiento claro evitan exponerlo otra vez.', 15, -5, -10],
      [1, '!p', 'Pedirle que espere a que la doctora se desocupe.', 'Espera veinte minutos frente a otros pacientes. La conversación arranca mal.', 'Ella debía responder, pero dejarlo expuesto aumentó la ofensa.', -10, -10, 5],
      [0, '!c', 'Explicarle que no hubo mala intención, que solo fue una broma entre compañeros y ya se borró.', 'El señor Aldana cancela su tratamiento y presenta una denuncia.', 'Restarle importancia es repetir la falta de respeto.', -30, 0, 25],
    ]],
  },
  {
    l: ['Confianza cuidada', 'El paciente supo la verdad por la clínica y el equipo tiene una regla clara.'],
    p: ['Daño contenido', 'La foto dejó de circular, pero faltó responderle bien al paciente o corregir la causa.'],
    c: ['La intimidad perdida', 'El paciente quedó expuesto y la clínica intentó restarle importancia.'],
  });
