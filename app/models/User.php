<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class User extends Model
{
    public function countAll(): int
    {
        $row = $this->fetchOne('SELECT COUNT(*) AS total FROM users');
        return (int) ($row['total'] ?? 0);
    }

    public function countByRole(string $role): int
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS total FROM users WHERE role = :role',
            ['role' => $role]
        );

        return (int) ($row['total'] ?? 0);
    }

    public function findByEmail(string $email): ?array
    {
        return $this->fetchOne(
            'SELECT id, name, email, password, role, ficha, active FROM users WHERE email = :email LIMIT 1',
            ['email' => $email]
        );
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO users (name, email, password, role, ficha, active, created_at, updated_at)
                VALUES (:name, :email, :password, :role, :ficha, 1, NOW(), NOW())';

        $this->query($sql, [
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => $data['role'] ?? 'aprendiz',
            'ficha' => $data['ficha'] ?? null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function findAll(): array
    {
        $sql = 'SELECT id, name, email, role, ficha, programa, active, created_at, updated_at
                FROM users
                ORDER BY created_at DESC';

        return $this->fetchAll($sql);
    }

    public function paginate(array $filters, int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        [$whereSql, $params] = $this->buildUserFilters($filters);
        $params['limit'] = $perPage;
        $params['offset'] = $offset;

        $sql = "SELECT id, name, email, role, ficha, programa, active, created_at, updated_at
                FROM users
                {$whereSql}
                ORDER BY created_at DESC, id DESC
                LIMIT :limit OFFSET :offset";

        return $this->fetchAllWithIntegers($sql, $params, ['limit', 'offset']);
    }

    public function countFiltered(array $filters): int
    {
        [$whereSql, $params] = $this->buildUserFilters($filters);
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM users {$whereSql}", $params);
        return (int) ($row['total'] ?? 0);
    }

    public function paginateLearners(array $filters, int $page = 1, int $perPage = 15): array
    {
        $filters['role'] = 'aprendiz';
        return $this->paginate($filters, $page, $perPage);
    }

    public function countFilteredLearners(array $filters): int
    {
        $filters['role'] = 'aprendiz';
        return $this->countFiltered($filters);
    }

    public function findByRole(string $role): array
    {
        $sql = 'SELECT id, name, email, role, ficha, programa, active, created_at, updated_at
                FROM users
                WHERE role = :role
                ORDER BY created_at DESC';

        return $this->fetchAll($sql, ['role' => $role]);
    }

    public function findById(int $id): ?array
    {
        $sql = 'SELECT id, name, email, role, ficha, programa, active, created_at, updated_at
                FROM users
                WHERE id = :id
                LIMIT 1';

        return $this->fetchOne($sql, ['id' => $id]);
    }

    public function findAuthById(int $id): ?array
    {
        $sql = 'SELECT id, name, email, password, role, ficha, programa, active, created_at, updated_at
                FROM users
                WHERE id = :id
                LIMIT 1';

        return $this->fetchOne($sql, ['id' => $id]);
    }

    public function update(int $id, array $data): bool
    {
        // Construir dinámicamente la query según los campos proporcionados
        $fields = [];
        $params = ['id' => $id];

        if (isset($data['name'])) {
            $fields[] = 'name = :name';
            $params['name'] = $data['name'];
        }

        if (isset($data['email'])) {
            $fields[] = 'email = :email';
            $params['email'] = $data['email'];
        }

        if (isset($data['role'])) {
            $fields[] = 'role = :role';
            $params['role'] = $data['role'];
        }

        if (isset($data['password'])) {
            $fields[] = 'password = :password';
            $params['password'] = $data['password'];
        }

        if (isset($data['ficha'])) {
            $fields[] = 'ficha = :ficha';
            $params['ficha'] = $data['ficha'];
        }

        if (isset($data['programa'])) {
            $fields[] = 'programa = :programa';
            $params['programa'] = $data['programa'];
        }

        if (isset($data['active'])) {
            $fields[] = 'active = :active';
            $params['active'] = $data['active'];
        }

        if (empty($fields)) {
            return false;
        }

        $fields[] = 'updated_at = NOW()';
        $sql = 'UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = :id';

        $this->query($sql, $params);

        return true;
    }

    public function delete(int $id): bool
    {
        $sql = 'DELETE FROM users WHERE id = :id';
        $this->query($sql, ['id' => $id]);

        return true;
    }

    /**
     * Obtiene el conteo de usuarios agrupados por rol
     *
     * @return array
     */
    public function getUsersByRole(): array
    {
        $sql = 'SELECT role, COUNT(*) as count
                FROM users
                WHERE active = 1
                GROUP BY role
                ORDER BY count DESC';

        return $this->fetchAll($sql, []);
    }

    /**
     * Obtiene los usuarios más recientes
     *
     * @param int $limit Número de usuarios a retornar
     * @return array
     */
    public function getRecentUsers(int $limit = 10): array
    {
        $limit = max(1, min(100, $limit));
        $sql = "SELECT id, name, email, role, created_at
                FROM users
                ORDER BY created_at DESC
                LIMIT {$limit}";

        return $this->fetchAll($sql, []);
    }

    private function buildUserFilters(array $filters): array
    {
        $conditions = [];
        $params = [];

        $role = trim((string) ($filters['role'] ?? ''));
        if ($role !== '') {
            $conditions[] = 'role = :role';
            $params['role'] = $role;
        }

        $name = trim((string) ($filters['name'] ?? ''));
        if ($name !== '') {
            $conditions[] = 'name LIKE :name';
            $params['name'] = '%' . $name . '%';
        }

        $email = trim((string) ($filters['email'] ?? ''));
        if ($email !== '') {
            $conditions[] = 'email LIKE :email';
            $params['email'] = '%' . $email . '%';
        }

        $ficha = trim((string) ($filters['ficha'] ?? ''));
        if ($ficha !== '') {
            $conditions[] = 'ficha LIKE :ficha';
            $params['ficha'] = '%' . $ficha . '%';
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status === 'active') {
            $conditions[] = 'active = 1';
        } elseif ($status === 'inactive') {
            $conditions[] = 'active = 0';
        }

        $whereSql = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);

        return [$whereSql, $params];
    }

    private function fetchAllWithIntegers(string $sql, array $params, array $intKeys): array
    {
        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $type = in_array($key, $intKeys, true) ? \PDO::PARAM_INT : \PDO::PARAM_STR;
            $stmt->bindValue(':' . $key, $value, $type);
        }

        $stmt->execute();
        return $stmt->fetchAll();
    }
}
