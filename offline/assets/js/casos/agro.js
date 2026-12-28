caso('agro', 'agr-carencia', 'Cosechar antes de tiempo', 'dec', 2, 6,
  'Trabajas en una finca de tomate. Llevas el cuaderno donde se anotan las aplicaciones al cultivo.',
  [['Don Aníbal', 'dueño de la finca'], ['Yuli', 'recolectora'], ['Señor Rentería', 'comprador']],
  {
    1: ['dec', 'El comprador ofrece un precio excelente si cosechan mañana. En el cuaderno ves una aplicación de hace tres días. La etiqueta pide esperar siete antes de cosechar.', [
      [2, '2a', 'Mostrarle a don Aníbal el cuaderno y la etiqueta antes de que responda.', 'Don Aníbal no lo recordaba. Se queda pensando, con el teléfono en la mano.', 'Ese plazo existe para que el producto no llegue con residuos a la mesa.', 10, -5, -25],
      [1, '2a', 'Decirle que es mejor esperar unos días.', 'Pregunta por qué. Vas por el cuaderno y ahí sí entiende.', 'El consejo es correcto, pero sin el dato suena a opinión.', 0, -10, -5],
      [0, '2b', 'Organizar ya la cosecha para no perder el precio; con un buen lavado será suficiente.', 'La cuadrilla queda citada a las 5. Don Aníbal cierra el trato.', 'Lavar no reemplaza el tiempo de espera que indica la etiqueta.', -5, 5, 40],
    ]],
    '2a': ['com', 'Don Aníbal dice: «Si le digo que no, le compra a otro». Hay un lote pequeño que no se ha aplicado en un mes.', [
      [2, '3a', 'Proponerle ofrecer mañana ese lote y el resto en cuatro días, explicando el motivo.', 'Don Aníbal llama. El señor Rentería acepta la primera parte y pregunta por el cuaderno.', 'Una alternativa con fecha ayuda a decir que no sin perder la venta.', 15, -5, -20],
      [1, '3a', 'Sugerirle que pida aplazar toda la compra una semana, así no hay ninguna duda con el producto.', 'El comprador acepta con descuento. El lote que sí estaba listo se queda sin vender.', 'Cuidas la salud, pero no aprovechas lo que ya estaba disponible.', 0, -15, -15],
      [0, '3b', 'Decirle que decida él, que es el dueño.', 'Don Aníbal se deja llevar por el precio y cita a la cuadrilla.', 'Tenías la información que él necesitaba para decidir bien.', -10, 0, 30],
    ]],
    '2b': ['com', 'Son las 5 de la mañana. Yuli pregunta si el tomate está «limpio», porque piensa llevar para su casa.', [
      [2, '3b', 'Decirle la verdad, detener la cosecha y despertar a don Aníbal.', 'Ya había tres canastillas llenas. Se apartan. Don Aníbal llega de mal humor.', 'Su pregunta muestra quién corre el riesgo: quien se come el tomate.', 10, -10, -25],
      [1, '3b', 'Decirle que no lleve de ese lote y seguir cosechando.', 'Yuli entiende y se lo cuenta a la cuadrilla. Todos paran a pedir explicaciones.', 'Si no es seguro para ella, tampoco lo es para quien lo compra.', -15, -5, 15],
      [0, '!c', 'Decirle que no hay problema.', 'El producto sale. Un control del comprador encuentra residuos y rechaza la carga.', 'Mentir sobre un alimento pone en riesgo a personas que nunca verás.', -30, 0, 45],
    ]],
    '3a': ['lid', 'La venta se hizo bien. Don Aníbal reconoce que la fecha se le pasó y quiere que no se repita.', [
      [2, '!l', 'Poner en cada lote un letrero con la fecha desde la que se puede cosechar.', 'La cuadrilla lo entiende con solo mirar. El comprador pide conocer el sistema.', 'Una señal a la vista de todos no depende de la memoria de nadie.', 15, 0, -25],
      [1, '!p', 'Ofrecerte a revisar tú el cuaderno antes de cada cosecha y avisarle si falta algún día.', 'Funciona hasta la semana en que tienes que viajar.', 'Es un buen compromiso, pero depende de una sola persona.', 5, 0, 5],
      [0, '!p', 'Decirle que lo tenga más presente la próxima vez.', 'Don Aníbal asiente. Dos meses después casi pasa lo mismo.', 'Recomendar atención no cambia la forma de trabajar.', -5, 0, 15],
    ]],
    '3b': ['dec', 'Hay canastillas cosechadas antes de tiempo y el camión del comprador viene en camino.', [
      [2, '!p', 'Llamar al comprador, contarle lo que pasó y separar ese producto.', 'El señor Rentería se molesta por el viaje, pero dice que volverá a llamar.', 'Avisar cuesta una venta; callar puede costar la salud de alguien.', 10, -10, -30],
      [1, '!p', 'Pedirle al comprador que venga en cuatro días, sin decirle la razón.', 'Acepta con dudas. El producto no sale, pero la confianza baja.', 'Evitas el daño, aunque el comprador merecía saber el motivo.', -10, -5, -15],
      [0, '!c', 'Mezclarlas con las del otro lote para que no se note.', 'Todo el cargamento queda en duda y el comprador lo devuelve completo.', 'Mezclar no elimina el riesgo: lo reparte y lo esconde.', -35, 0, 50],
    ]],
  },
  {
    l: ['Cosecha con respaldo', 'Se vendió lo que estaba listo y cada lote muestra ahora su fecha segura.'],
    p: ['A tiempo, por poco', 'El producto con residuos no llegó a la mesa, pero la finca puede volver a tropezar.'],
    c: ['Un precio muy alto', 'La finca vendió, o intentó vender, un producto que no era seguro.'],
  });

caso('agro', 'agr-envases', 'Los envases junto a la quebrada', 'com', 1, 6,
  'Haces tu práctica en una finca cafetera. La quebrada que la cruza abastece a tres familias más abajo.',
  [['Don Leonel', 'mayordomo'], ['Doña Mery', 'vecina de abajo'], ['Fredy', 'encargado de las aplicaciones']],
  {
    1: ['dec', 'Encuentras doce envases vacíos de plaguicida a dos metros de la quebrada. Algunos todavía tienen líquido y no llevas guantes.', [
      [2, '2a', 'No tocarlos, alejar a los demás del lugar y avisarle a don Leonel con una foto.', 'Don Leonel llega con Fredy y con guantes. Ven que uno está goteando.', 'Primero te proteges y avisas; tocar un envase con residuos puede intoxicarte.', 10, -5, -15],
      [1, '2a', 'Ir por unos guantes, volver rápido y recogerlos por tu cuenta antes de que alguno caiga al agua.', 'Los recoges con cuidado, pero no sabes dónde ponerlos. Llamas a don Leonel.', 'Te protegiste, aunque faltó avisar a quien sabe cómo manejarlos.', 0, -10, 0],
      [0, '2b', 'Quemarlos ahí mismo para que no lleguen al agua.', 'Sale un humo fuerte. Te arden los ojos y doña Mery se asoma, preocupada.', 'Quemar envases de plaguicida libera humo tóxico.', -15, -5, 40],
    ]],
    '2a': ['equ', 'Fredy dice que los dejó ahí porque el punto de recolección queda a una hora y nadie le presta el carro.', [
      [2, '3a', 'Preguntarle qué necesitaría y proponer guardarlos bajo techo hasta el próximo viaje al pueblo.', 'Fredy ofrece un cuarto con llave. Don Leonel acepta llevar los envases el sábado.', 'Resolver el obstáculo real funciona mejor que repetir la regla.', 15, -5, -20],
      [1, '3a', 'Explicarle con calma el daño que esos residuos les hacen al agua y a las familias de abajo.', 'Fredy lo entiende, pero repite que no tiene carro. Don Leonel dice que verá qué hace.', 'Crear conciencia ayuda, aunque el problema del transporte sigue.', 0, 0, 0],
      [0, '3b', 'Decirle que es un irresponsable.', 'Fredy se va sin responder. Los envases se quedan donde estaban.', 'Un insulto termina la conversación y deja intacto el peligro.', -25, -5, 20],
    ]],
    '2b': ['dec', 'El fuego sigue y el humo va hacia la casa de doña Mery. Te sientes con mareo.', [
      [2, '3b', 'Alejarte del humo, avisarle a doña Mery que salga y pedir ayuda a don Leonel.', 'Don Leonel llega, aleja a todos y llama a los bomberos. Te llevan a revisión médica.', 'Cuando algo sale mal, primero van las personas y luego la explicación.', 5, -10, -20],
      [1, '3b', 'Apagar el fuego con agua de la quebrada.', 'Se apaga, pero parte del agua sucia corre hacia la quebrada. Don Leonel llega corriendo.', 'Detienes el humo, aunque llevas los residuos al agua.', 0, -5, 15],
      [0, '!c', 'Quedarte vigilando hasta que se consuma.', 'Pierdes el conocimiento unos segundos. Doña Mery y su nieto también se sienten mal.', 'Permanecer en un humo tóxico empeora la intoxicación.', -20, -10, 50],
    ]],
    '3a': ['com', 'Los envases ya están guardados. Uno había goteado cerca del agua y abajo viven tres familias.', [
      [2, '!l', 'Pedirle a don Leonel que avisen hoy a las familias y consulten a la autoridad ambiental.', 'Doña Mery agradece el aviso y usa agua almacenada mientras revisan.', 'Quien puede verse afectado tiene derecho a saberlo a tiempo.', 20, -5, -25],
      [1, '!p', 'Revisar tú si el agua se ve o huele distinto.', 'No notas nada, pero eso no demuestra que esté limpia. Nadie avisa a las familias.', 'Muchos contaminantes no se ven ni se huelen.', -5, -5, 15],
      [0, '!p', 'No decir nada por ahora: los envases ya están guardados y no conviene alarmar a los vecinos sin pruebas.', 'Doña Mery se entera una semana después y deja de confiar en la finca.', 'Evitar la alarma no evita el riesgo; solo lo oculta.', -30, 0, 25],
    ]],
    '3b': ['lid', 'Doña Mery llega a la finca, molesta y preocupada por su familia. Pregunta qué está pasando.', [
      [2, '!p', 'Contarle los hechos, incluido tu error, y lo que harán hoy con el agua y los envases.', 'Está enojada, pero acepta no usar el agua hasta que la revisen.', 'Una explicación clara permite que las familias se protejan.', 15, -5, -20],
      [1, '!p', 'Decirle que don Leonel hablará con ella más tarde.', 'Se va sin saber si puede usar el agua, y pregunta a los vecinos.', 'La decisión es de él, pero el dato sobre el agua era urgente.', -10, -5, 10],
      [0, '!c', 'Decirle que no es para tanto.', 'Esa noche su nieto se enferma. La comunidad denuncia a la finca.', 'Restar importancia impide que la familia se proteja.', -35, 0, 40],
    ]],
  },
  {
    l: ['Agua cuidada', 'Las familias fueron avisadas y la finca tiene dónde guardar y cuándo entregar los envases.'],
    p: ['Un peligro contenido', 'Los envases ya no están junto al agua, pero faltó informar bien o resolver la causa.'],
    c: ['La quebrada pagó', 'Un manejo equivocado afectó a personas que no tuvieron cómo decidir.'],
  });

caso('agro', 'agr-riego', 'El agua no alcanza', 'equ', 2, 6,
  'Representas a tu finca en un distrito de riego. Es verano y el canal trae la mitad del agua.',
  [['Doña Rubiela', 'cultiva hortalizas'], ['Don Saúl', 'tiene el lote más grande'], ['Milton', 'cuida las compuertas']],
  {
    1: ['com', 'En la reunión, doña Rubiela dice que alguien abre la compuerta de noche y que sus lechugas se están secando. Todos miran a don Saúl.', [
      [2, '2a', 'Proponer revisar primero con Milton cuánta agua entra y a qué horas.', 'Milton trae sus notas: hay dos noches con el nivel muy bajo.', 'Revisar los datos evita acusar a alguien sin pruebas.', 10, -5, -10],
      [1, '2a', 'Pedir que cada quien diga cuánta agua está usando.', 'Cada persona da un número distinto. Al final deciden mirar las notas de Milton.', 'Escuchar a todos ayuda; los datos lo habrían aclarado antes.', 0, -10, 0],
      [0, '2b', 'Decir en voz alta lo que todos piensan: que fue don Saúl, porque su lote es el único que sigue verde.', 'Don Saúl se levanta: «Prueben eso». Se va con dos vecinos más.', 'Una acusación sin pruebas divide a quienes deben ponerse de acuerdo.', -30, 0, 20],
    ]],
    '2a': ['equ', 'Don Saúl admite que abrió la compuerta: se le estaba quemando el maíz y nadie le contestó el teléfono.', [
      [2, '3a', 'Reconocer que lo dijo y proponer un turno de emergencia que se pida antes de abrir.', 'Doña Rubiela sigue molesta, pero acepta si el aviso le llega a todos.', 'Darle un camino correcto a la urgencia reduce los atajos.', 15, -5, -15],
      [1, '3a', 'Pedirle que se disculpe con doña Rubiela.', 'Se disculpa entre dientes. El problema del agua sigue sin acuerdo.', 'La disculpa repara algo, pero no reparte el agua.', 5, 0, 0],
      [0, '3b', 'Exigir que le cierren el agua por una semana, para que nadie más se atreva a abrir de noche.', 'Don Saúl amenaza con abrirla a la fuerza. Milton no quiere problemas.', 'Un castigo que acaba con su cultivo solo aumenta la pelea.', -25, 0, 30],
    ]],
    '2b': ['lid', 'La mitad de la gente se fue. Doña Rubiela dice que esa noche cuidará la compuerta con un machete.', [
      [2, '3b', 'Pedirle que no vaya, buscar a don Saúl y proponer que hable con Milton presente.', 'Don Saúl acepta conversar mañana. Doña Rubiela se queda en casa.', 'Antes de repartir agua hay que evitar que alguien salga herido.', 15, -5, -30],
      [1, '3b', 'Ofrecerte a cuidar la compuerta con ella.', 'Pasan la noche en vela. No ocurre nada, pero el ambiente sigue caliente.', 'La acompañas, aunque la vigilancia mantiene la pelea.', 5, -10, 10],
      [0, '!c', 'Decirle que hace bien en defender lo suyo.', 'A medianoche hay gritos y golpes en la compuerta. Dos personas terminan heridas.', 'Apoyar una amenaza la acerca a cumplirse.', -30, -5, 50],
    ]],
    '3a': ['dec', 'Hay que repartir la mitad del agua entre once fincas. ¿Qué criterio propones?', [
      [2, '!l', 'Combinar el área y lo delicado de cada cultivo, y revisar los turnos cada semana.', 'Nadie recibe todo lo que quería. Todos entienden por qué, y se cumple.', 'Un criterio explicado y revisable es más fácil de aceptar.', 20, -5, -20],
      [1, '!p', 'Dar a todas las fincas el mismo número de horas, para que nadie pueda decir que hay preferencias.', 'Parece justo, pero a unos les sobra y otros pierden parte del cultivo.', 'Igual no siempre es equitativo cuando las necesidades son distintas.', 0, 0, 10],
      [0, '!p', 'Dar prioridad a los lotes más grandes, porque producen más.', 'Las fincas pequeñas dejan de asistir y vuelven las aperturas de noche.', 'Un reparto que excluye a los pequeños no se sostiene.', -25, 0, 25],
    ]],
    '3b': ['com', 'Logran reunirse otra vez, con desconfianza. Doña Rubiela y don Saúl no se miran.', [
      [2, '!p', 'Pedir que cada uno cuente qué puede perder esta semana, sin interrupciones.', 'Se escuchan por primera vez. Acuerdan turnos para siete días.', 'Conocer lo que arriesga el otro cambia el tono de la negociación.', 15, -10, -20],
      [1, '!p', 'Pedir que Milton decida y que todos obedezcan.', 'Hay orden por unos días. Milton se cansa de recibir los reclamos.', 'Alguien decide, pero el peso del conflicto queda sobre una sola persona.', 0, 0, 5],
      [0, '!c', 'Proponer que cada quien se defienda como pueda.', 'El canal queda sin control. El agua no alcanza a llegar a las últimas cuatro fincas.', 'Sin acuerdo, el agua se la queda quien está primero.', -35, 0, 40],
    ]],
  },
  {
    l: ['Agua con acuerdo', 'El agua sigue siendo poca, pero todas las fincas saben cuándo y por qué les toca.'],
    p: ['Un acuerdo frágil', 'Hay turnos y menos gritos, aunque el reparto todavía deja inconformes.'],
    c: ['Canal en disputa', 'La falta de agua terminó en una pelea entre vecinos y varios cultivos se perdieron.'],
  });

caso('agro', 'agr-hato', 'Tres vacas que no comen', 'dec', 2, 6,
  'Trabajas en un hato lechero. Te encargas del ordeño de la mañana y del registro de cada animal.',
  [['Doña Teresa', 'propietaria'], ['Duván', 'compañero de ordeño'], ['Doctora Salcedo', 'veterinaria']],
  {
    1: ['dec', 'Tres vacas babean, cojean y no quieren comer. Ayer entró un animal nuevo. El carro que recoge la leche pasa en una hora.', [
      [2, '2a', 'Separar las tres vacas y la nueva, y llamar a doña Teresa para que avise a la veterinaria.', 'Doña Teresa llama a la doctora Salcedo, que pide no mover animales ni entregar leche.', 'Separar y avisar rápido limita el contagio mientras alguien autorizado revisa.', 10, -5, -30],
      [1, '2a', 'Anotar con detalle los síntomas de cada una y contárselos a doña Teresa apenas llegue a la finca.', 'Llega a los cuarenta minutos y llama de inmediato. Las vacas siguieron juntas ese rato.', 'El registro es útil, pero la separación no podía esperar.', 0, -15, 10],
      [0, '2b', 'Ordeñarlas de último y esperar a ver si mejoran.', 'La leche se mezcla en el tanque. Al mediodía ya son cinco las vacas enfermas.', 'Varios animales con los mismos signos son una alerta, no una casualidad.', -10, 0, 40],
    ]],
    '2a': ['com', 'Duván cree que exageran: «Un vecino las curó con un remedio». Ya tiene el frasco en la mano.', [
      [2, '3a', 'Pedirle que espere a la doctora y explicarle que el remedio puede ocultar los signos.', 'Duván guarda el frasco. La doctora toma muestras esa misma mañana.', 'Medicar sin diagnóstico puede hacer daño y dificultar la revisión.', 10, 0, -15],
      [1, '3a', 'Quitarle el frasco y decirle que está prohibido.', 'No se aplica el remedio, pero Duván se aleja, disgustado.', 'Evitas el riesgo, aunque pierdes la ayuda de un compañero.', -15, 0, -10],
      [0, '3b', 'Dejar que lo pruebe en una sola vaca; si le sirve, habrán ganado tiempo antes de que llegue la doctora.', 'La vaca empeora. Ahora la doctora no sabe qué causó cada síntoma.', 'Probar a ciegas agrega un problema nuevo.', -10, -5, 25],
    ]],
    '2b': ['dec', 'Hay cinco vacas enfermas y leche mezclada en el tanque. Suena el pito del carro recolector.', [
      [2, '3b', 'No entregar la leche, separar a los animales y llamar ya a doña Teresa.', 'El conductor se va sin cargar. Doña Teresa llega asustada y llama a la veterinaria.', 'Retener la leche evita que el problema salga de la finca.', 5, -10, -30],
      [1, '3b', 'Decirle al conductor que vuelva por la tarde, sin explicarle.', 'Se va molesto. Ganas tiempo, pero sigue visitando otras fincas.', 'La leche no salió, aunque el conductor debía saberlo para no llevar el contagio.', -10, 0, 15],
      [0, '!c', 'Entregar la leche para no perder el día.', 'La planta rechaza la carga de toda la ruta. Dos fincas vecinas reportan animales enfermos.', 'Entregar con una sospecha afecta a consumidores y a otros productores.', -30, 5, 50],
    ]],
    '3a': ['lid', 'La doctora sospecha una enfermedad de reporte obligatorio. Doña Teresa teme que los vecinos la señalen.', [
      [2, '!l', 'Apoyarla para hacer el reporte hoy y avisar a los vecinos qué deben vigilar.', 'La autoridad sanitaria visita la finca. Dos vecinos revisan a tiempo sus animales.', 'Reportar pronto protege a toda la vereda, también a doña Teresa.', 15, -5, -30],
      [1, '!p', 'Hacer el reporte y no comentar nada a los vecinos.', 'La finca queda en orden. Un vecino pierde tres animales antes de saberlo.', 'Cumplir con el reporte es clave; avisar habría evitado más pérdidas.', -10, 0, 10],
      [0, '!p', 'Sugerirle que espere el resultado del laboratorio, para no generar rumores por algo sin confirmar.', 'La doctora reporta de todos modos. Se pierden dos días importantes.', 'La sospecha basta para reportar: el resultado puede tardar demasiado.', -15, -15, 25],
    ]],
    '3b': ['com', 'Llega la doctora Salcedo y pregunta desde cuándo están así y qué se les ha dado.', [
      [2, '!p', 'Contarle todo: las horas, la leche, el remedio si lo hubo y lo que dejaste pasar.', 'Con esa información define a quién aislar primero. El brote se frena.', 'Una veterinaria necesita los hechos completos, incluidos los errores.', 15, -5, -25],
      [1, '!p', 'Contarle los síntomas y mostrarle el registro.', 'El registro ayuda, pero ella descubre después los datos que faltaban.', 'Es información valiosa, aunque incompleta.', 0, -10, 0],
      [0, '!c', 'Decirle que empezó hace un rato.', 'La doctora calcula mal los días de contagio. El brote llega a otras dos fincas.', 'Cambiar una fecha altera todas las decisiones siguientes.', -30, 0, 45],
    ]],
  },
  {
    l: ['La vereda a salvo', 'El aislamiento y el reporte a tiempo frenaron el contagio en la finca y entre los vecinos.'],
    p: ['Brote controlado tarde', 'La situación se atendió, pero hubo pérdidas que un aviso más temprano habría evitado.'],
    c: ['El contagio salió', 'La demora o el silencio llevaron la enfermedad más allá de la finca.'],
  });

caso('agro', 'agr-tormenta', 'La cuadrilla y la tormenta', 'lid', 1, 5,
  'Coordinas hoy una cuadrilla de ocho personas que siembra en la parte alta de una finca.',
  [['Benjamín', 'el de más experiencia'], ['Lorena', 'recién llegada'], ['Ingeniero Pabón', 'pide terminar hoy']],
  {
    1: ['dec', 'Faltan dos surcos. El cielo se oscurece y oyes truenos cada vez más cerca. Benjamín dice que alcanzan a terminar.', [
      [2, '2a', 'Suspender la siembra y bajar todos ahora al salón cerrado de la finca.', 'Algunos protestan, pero recogen. Empieza a llover cuando van a mitad de camino.', 'Si oyes truenos, la tormenta ya está cerca: el lugar seguro es bajo techo.', 5, -15, -30],
      [1, '2a', 'Bajar primero a Lorena y a quienes no tienen experiencia.', 'Baja la mitad. Un rayo cae en la loma de enfrente y el resto corre detrás.', 'Pensaste en el riesgo, pero un rayo no distingue la experiencia.', -5, -5, 10],
      [0, '2b', 'Pedirles que apuren el paso: son solo dos surcos y, si se organizan, terminan antes de la lluvia.', 'A los diez minutos cae un aguacero con rayos. Todos siguen en campo abierto.', 'Ningún surco justifica dejar a ocho personas expuestas.', -15, 5, 45],
    ]],
    '2a': ['com', 'Van bajando. El ingeniero Pabón llama por radio: «¿Por qué pararon? Hoy se tenía que terminar».', [
      [2, '3a', 'Decirle que hay rayos, que todos bajan y que lo llamas al llegar con un plan.', 'Hay un silencio. Luego responde: «Bien. Avísenme cuando estén todos».', 'Un mensaje corto con el motivo y el siguiente paso evita una discusión larga.', 10, 0, -10],
      [1, '3a', 'Decirle que después le explicas y apagar el radio.', 'Bajan a salvo. El ingeniero queda molesto y preocupado por no saber más.', 'La prioridad es correcta, pero perder la comunicación en una emergencia es riesgoso.', -10, 0, 5],
      [0, '3b', 'Devolver a dos personas con experiencia para que adelanten lo que falta mientras los demás bajan.', 'Benjamín y otro compañero suben. La lluvia los alcanza en plena loma.', 'Ceder a la presión pone a dos personas en el peligro que ya habías visto.', -25, 0, 45],
    ]],
    '2b': ['lid', 'Están en campo abierto, con rayos. Tres personas corren hacia un árbol grande.', [
      [2, '3b', 'Llamarlos para que se alejen del árbol y bajar todos ya, dejando las herramientas.', 'Bajan empapados y con miedo, pero juntos.', 'Un árbol aislado atrae los rayos; las herramientas se recuperan después.', 10, -5, -25],
      [1, '3b', 'Correr al salón y esperar que los demás te sigan.', 'La mayoría te sigue. Al llegar, notas que faltan dos personas.', 'Vas al lugar correcto, pero quien coordina debe asegurarse de que vayan todos.', -15, 0, 20],
      [0, '!c', 'Refugiarse con ellos bajo el árbol hasta que pase.', 'Un rayo cae en el árbol. Hay tres personas heridas.', 'Refugiarse bajo un árbol aislado es una de las peores opciones con rayos.', -15, -10, 55],
    ]],
    '3a': ['equ', 'Todos están bajo techo. Hay que decidir qué pasa con los dos surcos y Benjamín sigue disgustado.', [
      [2, '!l', 'Contar a las personas, llamar al ingeniero y armar con Benjamín el plan de mañana.', 'Benjamín propone empezar más temprano. El ingeniero acepta.', 'Confirmar que están todos y planear juntos cierra bien la emergencia.', 15, 5, -10],
      [1, '!p', 'Dejar que cada quien se vaya a descansar y resolver mañana lo que falta, con la cabeza fría.', 'La gente descansa. Al otro día empiezan tarde porque nadie sabía la hora.', 'Es comprensible, pero faltaron cinco minutos de coordinación.', 0, -10, 0],
      [0, '!p', 'Decirle a Benjamín que casi los mata por terco.', 'Benjamín no vuelve a opinar, ni siquiera cuando ve un riesgo.', 'Humillar a alguien hace que el equipo deje de avisar.', -25, 0, 15],
    ]],
    '3b': ['com', 'Ya están en el salón, mojados y asustados. Lorena llora y pregunta por qué no bajaron antes.', [
      [2, '!p', 'Verificar que estén todos bien, reconocer tu error y acordar cuándo se suspende el trabajo.', 'Lorena se calma. El grupo acuerda parar con el primer trueno.', 'Reconocer la falla da valor a la regla nueva.', 20, -5, -20],
      [1, '!p', 'Decirle que ya pasó y repartirles algo caliente.', 'Todos lo agradecen. Nadie habla de qué hacer la próxima vez.', 'Cuidar a la gente es importante; aprender del susto también.', 5, 0, 10],
      [0, '!c', 'Explicarle que el ingeniero quería terminar hoy.', 'Lorena y otras dos personas renuncian esa noche.', 'La decisión en el campo era tuya; pasar la culpa quita confianza.', -35, 0, 15],
    ]],
  },
  {
    l: ['Todos de regreso', 'La siembra terminó un día después, con las ocho personas a salvo.'],
    p: ['Un susto grande', 'Nadie resultó herido, pero el equipo quedó tenso o sin una regla clara.'],
    c: ['Demasiado tarde', 'La presión por terminar pesó más que las señales del cielo.'],
  });
