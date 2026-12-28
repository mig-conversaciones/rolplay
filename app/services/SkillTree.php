<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Core\UserMessageException;
use App\Models\Expedition;
use App\Models\UserPerk;

/** Árbol de habilidades: textos, saldo y compra. Los efectos y costos están en ExpeditionRules. */
final class SkillTree
{
    private const array PERKS = [
        'escucha_activa' => ['Escucha activa', 'Tienes 1 pista por expedición: te dice qué competencia pesa más en la decisión.'],
        'buenas_preguntas' => ['Buenas preguntas', 'Tienes 2 pistas por expedición en lugar de 1.'],
        'leer_ambiente' => ['Leer el ambiente', 'Tus pistas se recargan cada vez que el nivel de los casos cambia.'],
        'serenidad' => ['Serenidad', 'Tu primera decisión desacertada de cada expedición te quita la mitad de confianza.'],
        'aplomo' => ['Aplomo', 'Las decisiones aceptables te quitan 6 de confianza en lugar de 12.'],
        'segunda_oportunidad' => ['Segunda oportunidad', 'Una vez por expedición, si la confianza llega a 0, vuelve a 25.'],
        'apoyo_mutuo' => ['Apoyo mutuo', 'La pausa de reflexión recupera 30 de confianza en lugar de 20.'],
        'celebrar_logros' => ['Celebrar logros', 'Recuperas 10 de confianza al cerrar un caso con 80 o más.'],
        'relevo' => ['Relevo', 'Una vez por expedición cambias un caso del mapa por otro.'],
        'explorar' => ['Explorar', 'Ves qué competencias practica cada camino antes de elegir.'],
        'anticipar' => ['Anticipar', 'Ves los caminos de todas las paradas, no solo los de la actual.'],
        'plan_b' => ['Plan B', 'Tus mapas pueden traer dos pausas de reflexión en lugar de una.'],
    ];

    public function __construct(
        private readonly Expedition $expeditions = new Expedition(),
        private readonly UserPerk $perks = new UserPerk(),
    ) {}

    public static function name(string $perk): string
    {
        return self::PERKS[$perk][0] ?? $perk;
    }

    /**
     * @return array{free: int, owned: list<string>, branches: list<array{key: string, label: string, available: int, perks: list<array{key: string, name: string, effect: string, level: int, cost: int, state: string}>}>}
     *     "state": owned, ready (se puede desbloquear), short (falta experiencia) o locked (falta la anterior)
     */
    public function state(int $userId): array
    {
        $owned = $this->perks->owned($userId);
        $earned = $this->expeditions->experience($userId);
        $free = $earned[ExpeditionRules::FREE_XP] ?? 0;
        $left = [];
        foreach (ExpeditionRules::TREE as $branch => $keys) {
            $spent = 0;
            foreach ($keys as $i => $key) {
                $spent += in_array($key, $owned, true) ? ExpeditionRules::COSTS[$i + 1] : 0;
            }
            // Primero se gasta la experiencia de la rama; lo que falte sale de la libre.
            $left[$branch] = max(0, ($earned[$branch] ?? 0) - $spent);
            $free -= max(0, $spent - ($earned[$branch] ?? 0));
        }

        $branches = [];
        foreach (ExpeditionRules::TREE as $branch => $keys) {
            $available = $left[$branch] + max(0, $free);
            $perks = [];
            $open = true;
            foreach ($keys as $i => $key) {
                $cost = ExpeditionRules::COSTS[$i + 1];
                $has = in_array($key, $owned, true);
                $perks[] = [
                    'key' => $key, 'name' => self::PERKS[$key][0], 'effect' => self::PERKS[$key][1], 'level' => $i + 1, 'cost' => $cost,
                    'state' => match (true) {
                        $has => 'owned',
                        !$open => 'locked',
                        $available >= $cost => 'ready',
                        default => 'short',
                    },
                ];
                $open = $has;
            }
            $branches[] = ['key' => $branch, 'label' => label($branch), 'available' => $available, 'perks' => $perks];
        }

        return ['free' => max(0, $free), 'owned' => $owned, 'branches' => $branches];
    }

    /** Cuántas habilidades se pueden desbloquear ahora mismo. */
    public function ready(int $userId): int
    {
        $states = array_merge(...array_map(static fn(array $b): array => array_column($b['perks'], 'state'), $this->state($userId)['branches']));

        return count(array_keys($states, 'ready', true));
    }

    public function completedBranches(int $userId): int
    {
        return ExpeditionRules::completedBranches($this->perks->owned($userId));
    }

    /** Desbloquear dos veces la misma habilidad no la cobra de nuevo. */
    public function unlock(int $userId, string $perk): void
    {
        if (!isset(self::PERKS[$perk])) {
            throw new HttpException(404, 'Esta habilidad no existe.');
        }
        Database::transaction(function () use ($userId, $perk): void {
            $this->expeditions->lockUser($userId);
            $found = array_column(array_merge(...array_column($this->state($userId)['branches'], 'perks')), null, 'key')[$perk];
            if ($found['state'] === 'owned') {
                return;
            }
            if ($found['state'] !== 'ready') {
                throw new UserMessageException($found['state'] === 'locked' ? 'Primero desbloquea la habilidad anterior de esta rama.' : 'Aún no tienes experiencia suficiente para esta habilidad.');
            }
            $this->perks->add($userId, $perk, $found['cost']);
        });
    }
}
