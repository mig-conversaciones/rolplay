<?php

declare(strict_types=1);

use App\Core\Router;

$learners = $learners ?? [];
$filters = $filters ?? [];
$pagination = $pagination ?? ['page' => 1, 'totalPages' => 1, 'total' => 0];

$buildPageUrl = static function (int $page, array $filters): string {
    $query = array_filter([
        'page' => $page > 1 ? $page : null,
        'name' => $filters['name'] ?? null,
        'email' => $filters['email'] ?? null,
        'ficha' => $filters['ficha'] ?? null,
        'status' => $filters['status'] ?? null,
    ], static fn ($value): bool => $value !== null && $value !== '');

    $base = Router::url('/instructor/aprendices');
    return $query === [] ? $base : $base . '?' . http_build_query($query);
};
?>

<div class="mb-8">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-3xl md:text-4xl font-bold text-neu-text-main mb-2">
                <i class="fas fa-user-graduate text-sena-green mr-2"></i>
                Gestion de Aprendices
            </h1>
            <p class="text-neu-text-light">
                Consulta y actualiza ficha, estado y credenciales de aprendices.
            </p>
        </div>
        <a href="<?= Router::url('/instructor') ?>" class="neu-flat px-4 py-2 rounded-full">
            <i class="fas fa-arrow-left"></i> Dashboard
        </a>
    </div>
</div>

<div class="neu-flat p-6 mb-8">
    <form method="get" action="<?= Router::url('/instructor/aprendices') ?>" class="grid md:grid-cols-4 gap-4">
        <div>
            <label for="learner-name" class="block text-sm font-semibold text-neu-text-main mb-2">Nombre</label>
            <input type="text" id="learner-name" name="name" value="<?= htmlspecialchars((string) ($filters['name'] ?? '')) ?>" placeholder="Buscar nombre..." class="neu-input w-full">
        </div>
        <div>
            <label for="learner-email" class="block text-sm font-semibold text-neu-text-main mb-2">Email</label>
            <input type="text" id="learner-email" name="email" value="<?= htmlspecialchars((string) ($filters['email'] ?? '')) ?>" placeholder="Buscar email..." class="neu-input w-full">
        </div>
        <div>
            <label for="learner-ficha" class="block text-sm font-semibold text-neu-text-main mb-2">Ficha</label>
            <input type="text" id="learner-ficha" name="ficha" value="<?= htmlspecialchars((string) ($filters['ficha'] ?? '')) ?>" placeholder="Buscar ficha..." class="neu-input w-full">
        </div>
        <div>
            <label for="learner-status" class="block text-sm font-semibold text-neu-text-main mb-2">Estado</label>
            <select id="learner-status" name="status" class="neu-input w-full">
                <option value="">Todos</option>
                <option value="active" <?= ($filters['status'] ?? '') === 'active' ? 'selected' : '' ?>>Activos</option>
                <option value="inactive" <?= ($filters['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactivos</option>
            </select>
        </div>
        <div class="md:col-span-4 flex flex-wrap gap-3 justify-end">
            <a href="<?= Router::url('/instructor/aprendices') ?>" class="neu-flat px-4 py-2 rounded-full">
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
        <?= number_format((int) ($pagination['total'] ?? 0)) ?> aprendiz(es) encontrados.
    </p>
    <p class="text-sm text-neu-text-light">
        Pagina <?= (int) ($pagination['page'] ?? 1) ?> de <?= (int) ($pagination['totalPages'] ?? 1) ?>
    </p>
</div>

<div class="neu-flat overflow-hidden">
    <div class="overflow-x-auto">
        <?php if ($learners === []): ?>
            <div class="p-12 text-center text-neu-text-light">
                No hay aprendices para mostrar con los filtros actuales.
            </div>
        <?php else: ?>
            <table class="w-full">
                <thead class="neu-convex">
                    <tr>
                        <th class="text-left py-4 px-6 font-semibold">ID</th>
                        <th class="text-left py-4 px-6 font-semibold">Nombre</th>
                        <th class="text-left py-4 px-6 font-semibold">Email</th>
                        <th class="text-left py-4 px-6 font-semibold">Ficha</th>
                        <th class="text-left py-4 px-6 font-semibold">Estado</th>
                        <th class="text-left py-4 px-6 font-semibold">Registro</th>
                        <th class="text-center py-4 px-6 font-semibold">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($learners as $learner): ?>
                        <?php $isActive = (int) ($learner['active'] ?? 0) === 1; ?>
                        <tr class="border-b border-neu-shadow-dark">
                            <td class="py-4 px-6 font-medium"><?= (int) $learner['id'] ?></td>
                            <td class="py-4 px-6 font-medium text-neu-text-main"><?= htmlspecialchars((string) $learner['name']) ?></td>
                            <td class="py-4 px-6 text-neu-text-light"><?= htmlspecialchars((string) $learner['email']) ?></td>
                            <td class="py-4 px-6 text-neu-text-light"><?= htmlspecialchars((string) ($learner['ficha'] ?? 'Sin asignar')) ?></td>
                            <td class="py-4 px-6">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $isActive ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-700' ?>">
                                    <?= $isActive ? 'Activo' : 'Inactivo' ?>
                                </span>
                            </td>
                            <td class="py-4 px-6 text-neu-text-light text-sm"><?= date('d/m/Y', strtotime((string) $learner['created_at'])) ?></td>
                            <td class="py-4 px-6 text-center">
                                <a href="<?= Router::url('/instructor/aprendices/' . $learner['id'] . '/edit') ?>" class="neu-icon-btn">
                                    <i class="fas fa-edit"></i>
                                </a>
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
