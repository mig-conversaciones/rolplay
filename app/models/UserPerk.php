<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** Habilidades que cada persona desbloqueó. */
final class UserPerk extends Model
{
    /** @return list<string> */
    public function owned(int $userId): array
    {
        return array_map(strval(...), array_column($this->fetchAll('SELECT perk_key FROM user_perks WHERE user_id = :user_id ORDER BY id', ['user_id' => $userId]), 'perk_key'));
    }

    public function add(int $userId, string $perk, int $cost): void
    {
        $this->query('INSERT INTO user_perks (user_id, perk_key, cost) VALUES (:user_id, :perk, :cost)', ['user_id' => $userId, 'perk' => $perk, 'cost' => $cost]);
    }
}
