<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class User extends Model
{
    private const string PUBLIC_COLUMNS = 'id, name, email, role, ficha, programa, active, created_at, updated_at';
    private const array EDITABLE = ['name', 'email', 'role', 'password', 'ficha', 'programa', 'active'];

    public function countAll(): int
    {
        return (int) ($this->fetchOne('SELECT COUNT(*) AS total FROM users')['total'] ?? 0);
    }

    public function countByRole(string $role): int
    {
        return (int) ($this->fetchOne('SELECT COUNT(*) AS total FROM users WHERE role = :role', ['role' => $role])['total'] ?? 0);
    }

    /** @return array<string, mixed>|null Incluye el hash de la contraseña: solo para autenticar */
    public function findByEmail(string $email): ?array
    {
        return $this->fetchOne('SELECT id, name, email, password, role, ficha, active FROM users WHERE email = :email', ['email' => $email]);
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        return $this->fetchOne('SELECT ' . self::PUBLIC_COLUMNS . ' FROM users WHERE id = :id', ['id' => $id]);
    }

    /** @return array<string, mixed>|null Incluye el hash de la contraseña: solo para autenticar */
    public function findAuthById(int $id): ?array
    {
        return $this->fetchOne('SELECT id, password, active FROM users WHERE id = :id', ['id' => $id]);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): int
    {
        $this->query(
            'INSERT INTO users (name, email, password, role, ficha, active) VALUES (:name, :email, :password, :role, :ficha, 1)',
            [
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => $data['role'] ?? 'aprendiz',
                'ficha' => ($data['ficha'] ?? '') !== '' ? $data['ficha'] : null,
            ],
        );

        return (int) $this->db->lastInsertId();
    }

    /** @param array<string, mixed> $data Las claves ausentes no se modifican; null vacía el campo */
    public function update(int $id, array $data): void
    {
        $data = array_intersect_key($data, array_flip(self::EDITABLE));
        if ($data === []) {
            return;
        }

        $assignments = implode(', ', array_map(static fn(string $field): string => "{$field} = :{$field}", array_keys($data)));
        $this->query("UPDATE users SET {$assignments} WHERE id = :id", [...$data, 'id' => $id]);
    }

    public function delete(int $id): void
    {
        $this->query('DELETE FROM users WHERE id = :id', ['id' => $id]);
    }

    /** @return list<int> */
    public function allIds(): array
    {
        return array_map(static fn(array $r): int => (int) $r['id'], $this->fetchAll('SELECT id FROM users ORDER BY id'));
    }

    /** @return list<array<string, mixed>> */
    public function listForExport(): array
    {
        return $this->fetchAll('SELECT id, name, email, role, ficha, created_at FROM users ORDER BY id');
    }

    /** @return list<array<string, mixed>> */
    public function getRecentUsers(int $limit): array
    {
        return $this->fetchAll('SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC, id DESC LIMIT :limit', ['limit' => $limit]);
    }

    /**
     * @param array<string, string> $filters
     * @return list<array<string, mixed>>
     */
    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = self::filters($filters);

        return $this->fetchAll(
            'SELECT ' . self::PUBLIC_COLUMNS . " FROM users {$where} ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset",
            [...$params, 'limit' => $perPage, 'offset' => ($page - 1) * $perPage],
        );
    }

    /** @param array<string, string> $filters */
    public function countFiltered(array $filters): int
    {
        [$where, $params] = self::filters($filters);

        return (int) ($this->fetchOne("SELECT COUNT(*) AS total FROM users {$where}", $params)['total'] ?? 0);
    }

    /**
     * @param array<string, string> $filters
     * @return array{0: string, 1: array<string, string>}
     */
    private static function filters(array $filters): array
    {
        $conditions = $params = [];
        if (($filters['role'] ?? '') !== '') {
            $conditions[] = 'role = :role';
            $params['role'] = $filters['role'];
        }
        foreach (['name', 'email', 'ficha'] as $field) {
            if (($filters[$field] ?? '') !== '') {
                $conditions[] = "{$field} LIKE :{$field}";
                $params[$field] = '%' . addcslashes($filters[$field], '%_\\') . '%';
            }
        }
        match ($filters['status'] ?? '') {
            'active' => $conditions[] = 'active = 1',
            'inactive' => $conditions[] = 'active = 0',
            default => null,
        };

        return [$conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions), $params];
    }
}
