<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Expedition;

/** Piezas con las que se arma un personaje. Los dibujos y colores están en public/assets/js/game/sprites.js. */
final class AvatarCatalog
{
    public const array LABELS = ['skin' => 'Tono de piel', 'hair' => 'Peinado', 'hairColor' => 'Color del pelo', 'outfit' => 'Ropa', 'color' => 'Color de la ropa', 'accessory' => 'Accesorio'];
    public const array PARTS = [
        'skin' => ['s1' => 'Muy claro', 's2' => 'Claro', 's3' => 'Trigueño', 's4' => 'Moreno', 's5' => 'Oscuro', 's6' => 'Muy oscuro'],
        'hair' => ['corto' => 'Corto', 'rapado' => 'Rapado', 'largo' => 'Largo', 'ondulado' => 'Ondulado', 'rizado' => 'Rizado', 'recogido' => 'Recogido', 'coleta' => 'Coleta', 'trenzas' => 'Trenzas', 'panuelo' => 'Pañuelo'],
        'hairColor' => ['negro' => 'Negro', 'castano' => 'Castaño', 'miel' => 'Miel', 'rubio' => 'Rubio', 'rojizo' => 'Rojizo', 'canoso' => 'Canoso', 'azul' => 'Azul', 'rosa' => 'Rosa'],
        'outfit' => ['camiseta' => 'Camiseta', 'buzo' => 'Buzo', 'camisa' => 'Camisa y corbata', 'overol' => 'Overol', 'vestido' => 'Vestido', 'chaleco' => 'Chaleco reflectivo', 'explorador' => 'Chaqueta de exploración', 'capa' => 'Capa de estrellas'],
        'color' => ['verde' => 'Verde', 'azul' => 'Azul', 'rojo' => 'Rojo', 'amarillo' => 'Amarillo', 'morado' => 'Morado', 'naranja' => 'Naranja', 'turquesa' => 'Turquesa', 'gris' => 'Gris'],
        'accessory' => ['ninguno' => 'Ninguno', 'gafas' => 'Gafas', 'gorra' => 'Gorra', 'audifonos' => 'Audífonos', 'bufanda' => 'Bufanda de noche', 'laureles' => 'Corona de laureles'],
    ];
    /** Prendas que se ganan: [dato, cantidad, cómo se consigue]. */
    private const array REWARDS = [
        'explorador' => ['finished', 1, 'Termina una expedición, ganes o pierdas.'],
        'bufanda' => ['won', 1, 'Gana una expedición.'],
        'laureles' => ['won', 3, 'Gana tres expediciones.'],
        'capa' => ['branches', 1, 'Completa una rama de habilidades.'],
    ];

    /** @return array<string, string> Personaje provisional, siempre igual para la misma persona */
    public static function suggestion(int $userId): array
    {
        $avatar = [];
        foreach (self::PARTS as $part => $choices) {
            $free = array_keys(array_diff_key($choices, self::REWARDS));
            $avatar[$part] = (string) $free[crc32($part . $userId) % count($free)];
        }

        return [...$avatar, 'accessory' => 'ninguno'];
    }

    /** @return array<string, string> Prendas que aún no ha ganado y cómo conseguirlas */
    public static function locked(int $userId): array
    {
        $done = [...(new Expedition())->totals($userId), 'branches' => (new SkillTree())->completedBranches($userId)];

        return array_map(static fn(array $r): string => $r[2], array_filter(self::REWARDS, static fn(array $r): bool => $done[$r[0]] < $r[1]));
    }

    /**
     * Acepta solo piezas del catálogo que la persona ya tiene.
     *
     * @param array<string, mixed> $input
     * @param array<string, string> $locked
     * @return array<string, string>|null
     */
    public static function clean(array $input, array $locked): ?array
    {
        $avatar = [];
        foreach (self::PARTS as $part => $choices) {
            $value = $input[$part] ?? null;
            if (!is_string($value) || !isset($choices[$value]) || isset($locked[$value])) {
                return null;
            }
            $avatar[$part] = $value;
        }

        return $avatar;
    }
}
