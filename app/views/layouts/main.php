<?php
/**
 * @var string $appName
 * @var ?array<string, mixed> $user
 * @var int $unreadNotifications
 * @var ?array{type: string, message: string} $flash
 * @var list<array{label: string, path: string, icon: string, active: bool}> $navigation
 * @var string $content
 */
$pageTitle = ($title ?? '') !== '' ? $title . ' · ' . $appName : $appName;
$flashIcons = ['success' => 'check', 'error' => 'error', 'warning' => 'alert', 'info' => 'info'];
$navLinks = static function (array $items): string {
    $html = '';
    foreach ($items as $item) {
        $html .= '<li><a class="nav-link"' . attrs(['href' => url($item['path']), 'aria-current' => $item['active'] ? 'page' : null]) . '>'
            . icon($item['icon']) . e($item['label']) . '</a></li>';
    }

    return $html;
};
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#e0e5ec">
    <meta name="csrf-token" content="<?= e(\App\Core\Controller::csrfToken()) ?>">
    <link rel="icon" type="image/png" href="<?= e(asset('images/favicon.png')) ?>">
    <link rel="preload" href="<?= e(url('/assets/fonts/outfit.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <script type="module" src="<?= e(asset('js/app.js')) ?>"></script>
</head>
<body class="flex flex-col">
<a class="skip" href="#contenido">Saltar al contenido</a>

<header class="site-head">
    <div class="mx-auto flex w-full max-w-7xl flex-wrap items-center gap-2 px-4 py-3">
        <a class="brand" href="<?= e(url('/')) ?>">
            <img src="<?= e(asset('images/sena.webp')) ?>" alt="SENA" width="40" height="40" class="max-sm:hidden"><span class="brand-line max-sm:hidden" aria-hidden="true"></span>
            <img src="<?= e(asset('images/mark.webp')) ?>" alt="" width="40" height="37"><span class="max-sm:text-lg"><?= preg_replace('/\bEDU\b/', '<span class="edu">EDU</span>', e($appName)) ?></span>
        </a>
<?php if ($user !== null): ?>
        <?php /* Con muchas secciones, solo el texto cabe en una línea. */ ?>
        <nav class="ms-auto hidden xl:block<?= count($navigation) > 6 ? ' [&_.icon]:hidden' : '' ?>" aria-label="Principal">
            <ul class="flex"><?= $navLinks($navigation) ?></ul>
        </nav>
        <div class="ms-auto flex items-center gap-1 xl:ms-2">
            <a class="nav-link" href="<?= e(url('/notifications')) ?>" aria-label="Notificaciones<?= $unreadNotifications > 0 ? ': ' . $unreadNotifications . ' sin leer' : '' ?>">
                <?= icon('bell') ?><?php if ($unreadNotifications > 0): ?><span class="count" aria-hidden="true"><?= min(99, $unreadNotifications) ?></span><?php endif ?>
            </a>
            <button type="button" class="nav-link" data-open-dialog="menu" aria-haspopup="dialog">
                <?= icon('menu', 'xl:hidden') ?><?= icon('user', 'max-xl:hidden') ?><span class="max-sm:sr-only"><span class="xl:hidden">Menú</span><span class="max-xl:hidden">Mi cuenta</span></span>
            </button>
        </div>
<?php else: ?>
        <nav class="ms-auto" aria-label="Principal">
            <ul class="flex items-center gap-1 sm:gap-3">
                <li><a class="nav-link max-sm:hidden" href="<?= e(url('/login')) ?>"><?= icon('login') ?>Entrar</a></li>
                <li><a class="btn" href="<?= e(url('/register')) ?>"><?= icon('user', 'max-sm:hidden') ?>Registrarse</a></li>
            </ul>
        </nav>
<?php endif ?>
    </div>
</header>

<?php if ($user !== null): ?>
<dialog class="dialog drawer" id="menu" aria-labelledby="menu-titulo" closedby="any">
    <div class="mb-4 flex items-start justify-between gap-3">
        <div class="min-w-0">
            <h1 id="menu-titulo"><?= e($user['name']) ?></h1>
            <p class="hint"><?= e(label($user['role'])) ?><?= ($user['ficha'] ?? '') !== '' ? ' · Ficha ' . e($user['ficha']) : '' ?></p>
        </div>
        <button type="button" class="btn btn-quiet btn-icon" data-close-dialog aria-label="Cerrar menú"><?= icon('close') ?></button>
    </div>
    <nav aria-label="Menú" class="xl:hidden"><ul class="grid"><?= $navLinks($navigation) ?></ul></nav>
    <div class="grid gap-1 border-line max-xl:mt-3 max-xl:border-t max-xl:pt-3">
        <a class="nav-link" href="<?= e(url('/profile')) ?>"><?= icon('user') ?>Mi perfil</a>
        <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="nav-link w-full"><?= icon('logout') ?>Cerrar sesión</button></form>
    </div>
</dialog>
<?php endif ?>

<main id="contenido" tabindex="-1" class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 md:py-9">
<?php if ($flash !== null): ?>
    <p class="notice is-<?= e($flash['type']) ?> mb-6" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= icon($flashIcons[$flash['type']] ?? 'info') ?><span><?= e($flash['message']) ?></span></p>
<?php endif ?>
    <?= $content ?>
</main>

<footer class="site-foot mt-8">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-6 gap-y-3 px-4 py-5 text-muted">
        <p>Producto Técnico Pedagógico · SENA, Centro Agropecuario de Buga, Regional Valle</p>
    </div>
</footer>

<dialog class="dialog" id="confirmar" aria-labelledby="confirmar-titulo" aria-describedby="confirmar-texto">
    <h1 id="confirmar-titulo">Confirma la acción</h1>
    <p id="confirmar-texto" class="mt-2"></p>
    <form method="dialog">
        <button class="btn btn-secondary" value="cancel" autofocus>Cancelar</button>
        <button class="btn btn-danger" value="ok" data-confirm-ok>Continuar</button>
    </form>
</dialog>
</body>
</html>
