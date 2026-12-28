<?php /** Aviso previo al inicio de sesión de Puter: se muestra desde public/assets/js/puter.js. */ ?>
<dialog class="dialog pop" id="puter-aviso" aria-labelledby="puter-titulo">
    <h1 id="puter-titulo">Usar inteligencia artificial</h1>
    <div class="mt-3 grid gap-3">
        <p>Los textos los crea Puter, un servicio externo. Se abrirá una ventana suya para que inicies sesión con tu propia cuenta.</p>
        <p>Le enviaremos el contenido de esta actividad, no tu nombre ni tu correo. Si prefieres no hacerlo, puedes seguir sin IA.</p>
    </div>
    <form method="dialog">
        <button class="btn btn-secondary" value="cancel" autofocus>Seguir sin IA</button>
        <button class="btn" value="ok">Continuar con Puter</button>
    </form>
</dialog>
