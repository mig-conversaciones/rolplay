<?php

declare(strict_types=1);

use App\Core\Router;

$users = $users ?? [];
$filters = $filters ?? [];
$pagination = $pagination ?? ['page' => 1, 'totalPages' => 1, 'total' => 0];

$buildPageUrl = static function (int $page, array $filters): string {
    $query = array_filter([
        'page' => $page > 1 ? $page : null,
        'role' => $filters['role'] ?? null,
        'name' => $filters['name'] ?? null,
        'email' => $filters['email'] ?? null,
        'status' => $filters['status'] ?? null,
    ], static fn ($value): bool => $value !== null && $value !== '');

    $base = Router::url('/admin/users');
    return $query === [] ? $base : $base . '?' . http_build_query($query);
};
?>

<div id="admin-users-page">
<div class="mb-8">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-3xl md:text-4xl font-bold text-neu-text-main mb-2">
                <i class="fas fa-users text-sena-blue mr-2"></i>
                Gestion de Usuarios
            </h1>
            <p class="text-neu-text-light">
                Administra usuarios con filtros y paginacion para escalar el crecimiento del sistema.
            </p>
        </div>
        <div class="flex gap-3">
            <a href="<?= Router::url('/admin/users/create') ?>" class="neu-btn-primary px-4 py-2 rounded-full">
                <i class="fas fa-user-plus"></i> Crear Usuario
            </a>
            <a href="<?= Router::url('/admin') ?>" class="neu-flat px-4 py-2 rounded-full">
                <i class="fas fa-arrow-left"></i> Dashboard
            </a>
        </div>
    </div>
</div>

<div class="neu-flat p-6 mb-8">
    <form method="get" action="<?= Router::url('/admin/users') ?>" class="grid md:grid-cols-4 gap-4">
        <div>
            <label for="filter-role" class="block text-sm font-semibold text-neu-text-main mb-2">Rol</label>
            <select id="filter-role" name="role" class="neu-input w-full">
                <option value="">Todos</option>
                <option value="admin" <?= ($filters['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrador</option>
                <option value="instructor" <?= ($filters['role'] ?? '') === 'instructor' ? 'selected' : '' ?>>Instructor</option>
                <option value="aprendiz" <?= ($filters['role'] ?? '') === 'aprendiz' ? 'selected' : '' ?>>Aprendiz</option>
            </select>
        </div>
        <div>
            <label for="search-name" class="block text-sm font-semibold text-neu-text-main mb-2">Nombre</label>
            <input type="text" id="search-name" name="name" value="<?= htmlspecialchars((string) ($filters['name'] ?? '')) ?>" placeholder="Buscar nombre..." class="neu-input w-full">
        </div>
        <div>
            <label for="search-email" class="block text-sm font-semibold text-neu-text-main mb-2">Email</label>
            <input type="text" id="search-email" name="email" value="<?= htmlspecialchars((string) ($filters['email'] ?? '')) ?>" placeholder="Buscar email..." class="neu-input w-full">
        </div>
        <div>
            <label for="filter-status" class="block text-sm font-semibold text-neu-text-main mb-2">Estado</label>
            <select id="filter-status" name="status" class="neu-input w-full">
                <option value="">Todos</option>
                <option value="active" <?= ($filters['status'] ?? '') === 'active' ? 'selected' : '' ?>>Activos</option>
                <option value="inactive" <?= ($filters['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactivos</option>
            </select>
        </div>
        <div class="md:col-span-4 flex flex-wrap gap-3 justify-end">
            <a href="<?= Router::url('/admin/users') ?>" class="neu-flat px-4 py-2 rounded-full">
                <i class="fas fa-rotate-left"></i> Limpiar
            </a>
            <button type="submit" class="neu-btn-primary px-4 py-2 rounded-full">
                <i class="fas fa-search"></i> Aplicar filtros
            </button>
        </div>
    </form>
</div>

<div class="flex items-center justify-between mb-4">
    <p class="text-sm text-neu-text-light">
        <?= number_format((int) ($pagination['total'] ?? 0)) ?> usuario(s) encontrados.
    </p>
    <p class="text-sm text-neu-text-light">
        Pagina <?= (int) ($pagination['page'] ?? 1) ?> de <?= (int) ($pagination['totalPages'] ?? 1) ?>
    </p>
</div>

<div class="neu-flat overflow-hidden">
    <div class="overflow-x-auto">
        <?php if (empty($users)): ?>
            <div class="p-12 text-center">
                <h3 class="text-2xl font-bold text-neu-text-main mb-2">No hay usuarios para mostrar</h3>
                <p class="text-neu-text-light mb-4">Ajusta los filtros o crea un nuevo usuario.</p>
                <a href="<?= Router::url('/admin/users/create') ?>" class="neu-btn-primary px-4 py-2 rounded-full mt-4">
                    <i class="fas fa-user-plus"></i> Crear Usuario
                </a>
            </div>
        <?php else: ?>
            <table class="w-full">
                <thead class="neu-convex">
                    <tr>
                        <th class="text-left py-4 px-6 font-semibold">ID</th>
                        <th class="text-left py-4 px-6 font-semibold">Nombre</th>
                        <th class="text-left py-4 px-6 font-semibold">Email</th>
                        <th class="text-left py-4 px-6 font-semibold">Rol</th>
                        <th class="text-left py-4 px-6 font-semibold">Ficha</th>
                        <th class="text-left py-4 px-6 font-semibold">Estado</th>
                        <th class="text-left py-4 px-6 font-semibold">Registro</th>
                        <th class="text-center py-4 px-6 font-semibold">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $listedUser): ?>
                        <?php
                        $role = (string) ($listedUser['role'] ?? 'aprendiz');
                        $roleClass = match ($role) {
                            'admin' => 'bg-purple-100 text-purple-800',
                            'instructor' => 'bg-blue-100 text-blue-800',
                            default => 'bg-green-100 text-green-800',
                        };
                        $isActive = (int) ($listedUser['active'] ?? 0) === 1;
                        ?>
                        <tr class="border-b border-neu-shadow-dark">
                            <td class="py-4 px-6 font-medium"><?= (int) $listedUser['id'] ?></td>
                            <td class="py-4 px-6 text-neu-text-main font-medium"><?= htmlspecialchars((string) $listedUser['name']) ?></td>
                            <td class="py-4 px-6 text-neu-text-light"><?= htmlspecialchars((string) $listedUser['email']) ?></td>
                            <td class="py-4 px-6">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $roleClass ?>">
                                    <?= htmlspecialchars($role) ?>
                                </span>
                            </td>
                            <td class="py-4 px-6 text-neu-text-light"><?= htmlspecialchars((string) ($listedUser['ficha'] ?? 'Sin asignar')) ?></td>
                            <td class="py-4 px-6">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $isActive ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-700' ?>">
                                    <?= $isActive ? 'Activo' : 'Inactivo' ?>
                                </span>
                            </td>
                            <td class="py-4 px-6 text-neu-text-light text-sm"><?= date('d/m/Y', strtotime((string) $listedUser['created_at'])) ?></td>
                            <td class="py-4 px-6">
                                <div class="flex gap-2 justify-center">
                                    <a href="<?= Router::url('/admin/users/' . $listedUser['id'] . '/edit') ?>" class="neu-icon-btn">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button type="button"
                                            class="neu-icon-btn"
                                            data-delete-user
                                            data-user-id="<?= (int) $listedUser['id'] ?>"
                                            data-user-name="<?= htmlspecialchars((string) $listedUser['name'], ENT_QUOTES) ?>">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php if ((int) ($pagination['totalPages'] ?? 1) > 1): ?>
    <div class="mt-6 flex flex-wrap items-center justify-center gap-2">
        <?php $currentPage = (int) ($pagination['page'] ?? 1); ?>
        <?php $startPage = max(1, $currentPage - 2); ?>
        <?php $endPage = min((int) $pagination['totalPages'], $currentPage + 2); ?>
        <a href="<?= htmlspecialchars($buildPageUrl(max(1, $currentPage - 1), $filters)) ?>"
           class="neu-flat px-4 py-2 rounded-full <?= $currentPage <= 1 ? 'pointer-events-none opacity-50' : '' ?>">
            <i class="fas fa-chevron-left"></i>
        </a>
        <?php for ($page = $startPage; $page <= $endPage; $page++): ?>
            <a href="<?= htmlspecialchars($buildPageUrl($page, $filters)) ?>"
               class="<?= $page === $currentPage ? 'neu-btn-primary' : 'neu-flat' ?> px-4 py-2 rounded-full">
                <?= $page ?>
            </a>
        <?php endfor; ?>
        <a href="<?= htmlspecialchars($buildPageUrl(min((int) $pagination['totalPages'], $currentPage + 1), $filters)) ?>"
           class="neu-flat px-4 py-2 rounded-full <?= $currentPage >= (int) $pagination['totalPages'] ? 'pointer-events-none opacity-50' : '' ?>">
            <i class="fas fa-chevron-right"></i>
        </a>
    </div>
<?php endif; ?>

<div id="delete-modal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
    <div class="neu-flat max-w-md w-full p-6">
        <div class="text-center mb-6">
            <h3 class="text-2xl font-bold text-neu-text-main mb-2">Eliminar usuario</h3>
            <p class="text-neu-text-light">
                Estas a punto de eliminar a <strong id="delete-user-name"></strong>. Esta accion no se puede deshacer.
            </p>
        </div>
        <form id="delete-form" method="POST" action="">
            <?= \App\Core\Controller::csrfField() ?>
            <div class="flex gap-3">
                <button type="button" data-close-delete-modal class="flex-1 neu-flat px-4 py-3 rounded-full font-semibold">
                    Cancelar
                </button>
                <button type="submit" class="flex-1 neu-btn-primary px-4 py-3 rounded-full font-semibold">
                    <i class="fas fa-trash mr-2"></i>Eliminar
                </button>
            </div>
        </form>
    </div>
</div>

<script type="application/json" id="admin-users-data"><?= json_encode([
    'deleteBaseUrl' => Router::url('/admin/users'),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= Router::url('/assets/js/pages/admin-users-index.js') ?>"></script>
</div>
