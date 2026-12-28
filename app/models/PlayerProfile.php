<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class PlayerProfile extends Model
{
    /** @return array<string, string>|null */
    public function avatar(int $userId): ?array
    {
        $row = $this->fetchOne('SELECT avatar_json FROM player_profiles WHERE user_id = :id', ['id' => $userId]);

        return $row === null ? null : self::decode($row['avatar_json']);
    }

    /** @param array<string, string> $avatar */
    public function saveAvatar(int $userId, array $avatar): void
    {
        $json = json_encode($avatar, JSON_THROW_ON_ERROR);
        $this->query('INSERT INTO player_profiles (user_id, avatar_json) VALUES (:id, :avatar) ON DUPLICATE KEY UPDATE avatar_json = :again', ['id' => $userId, 'avatar' => $json, 'again' => $json]);
    }
}
