<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\HttpException;
use App\Core\UserMessageException;
use App\Models\PlayerProfile;
use App\Models\UserPerk;
use App\Services\AvatarCatalog;
use App\Services\ExpeditionRules;
use App\Services\SkillTree;
use Tests\DatabaseTestCase;

final class SkillTreeTest extends DatabaseTestCase
{
    private SkillTree $tree;
    private int $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tree = new SkillTree();
        $this->user = $this->createUser();
    }

    public function testComprarDescuentaDeLaRamaYLuegoDeLaExperienciaLibre(): void
    {
        $this->earn(['comunicacion' => 40, 'liderazgo' => 10, ExpeditionRules::FREE_XP => 65]);
        self::assertSame(4, $this->tree->ready($this->user));

        $this->tree->unlock($this->user, 'escucha_activa');
        self::assertSame([75, 75, 65], [$this->available(0), $this->available(1), $this->available(2)]);
        $this->tree->unlock($this->user, 'buenas_preguntas'); // 10 de la rama y 60 libres.
        self::assertSame([5, 15, 5], [$this->available(0), $this->available(1), $this->available(2)]);
        self::assertSame(0, $this->tree->ready($this->user));
    }

    public function testNoSePuedeComprarSinSaldoNiFueraDeOrden(): void
    {
        $this->earn(['comunicacion' => 29, 'liderazgo' => 500]);
        foreach (['escucha_activa' => 'experiencia suficiente', 'aplomo' => 'habilidad anterior'] as $perk => $reason) {
            try {
                $this->tree->unlock($this->user, $perk);
                self::fail("Se compró {$perk}.");
            } catch (UserMessageException $error) {
                self::assertStringContainsString($reason, $error->getMessage());
            }
        }
        self::assertSame([], (new UserPerk())->owned($this->user));

        $this->expectException(HttpException::class);
        $this->tree->unlock($this->user, 'inventada');
    }

    public function testComprarDosVecesCobraUna(): void
    {
        $this->earn(['liderazgo' => 100]);
        $this->tree->unlock($this->user, 'serenidad');
        $this->tree->unlock($this->user, 'serenidad');

        self::assertSame(['serenidad'], (new UserPerk())->owned($this->user));
        self::assertSame(70, $this->available(1));
    }

    public function testCadaHabilidadTieneTextoYCosto(): void
    {
        foreach ($this->tree->state($this->user)['branches'] as $branch) {
            self::assertSame([30, 70, 120], array_column($branch['perks'], 'cost'));
            self::assertNotContains('', array_column($branch['perks'], 'effect'));
        }
    }

    public function testElPersonajeSoloAceptaPiezasGanadas(): void
    {
        $avatar = AvatarCatalog::suggestion($this->user);
        $locked = AvatarCatalog::locked($this->user);
        self::assertSame(['explorador', 'capa', 'bufanda', 'laureles'], array_values(array_intersect(['explorador', 'capa', 'bufanda', 'laureles'], array_keys($locked))));
        self::assertSame($avatar, AvatarCatalog::clean($avatar, $locked));
        self::assertNull(AvatarCatalog::clean([...$avatar, 'outfit' => 'capa'], $locked));
        self::assertNull(AvatarCatalog::clean([...$avatar, 'hair' => '<img>'], $locked));
        self::assertNull(AvatarCatalog::clean([...$avatar, 'skin' => ['s1']], $locked));
        self::assertNull(AvatarCatalog::clean([], $locked));

        $this->earn(['liderazgo' => 500], 'won');
        foreach (ExpeditionRules::TREE['liderazgo'] as $perk) {
            $this->tree->unlock($this->user, $perk);
        }
        self::assertSame(['laureles'], array_keys(AvatarCatalog::locked($this->user)));
    }

    public function testElPersonajeSeGuarda(): void
    {
        $profile = new PlayerProfile();
        self::assertNull($profile->avatar($this->user));
        $avatar = AvatarCatalog::suggestion($this->user);
        $profile->saveAvatar($this->user, $avatar);
        $profile->saveAvatar($this->user, [...$avatar, 'color' => 'rojo']);
        self::assertSame('rojo', $profile->avatar($this->user)['color'] ?? null);
    }

    /** @param array<string, int> $xp */
    private function earn(array $xp, string $status = 'lost'): void
    {
        $this->execute(
            'INSERT INTO expeditions (user_id, map_json, perks_json, status, xp_json) VALUES (?, "{}", "{}", ?, ?)',
            [$this->user, $status, json_encode($xp, JSON_THROW_ON_ERROR)],
        );
    }

    private function available(int $branch): int
    {
        return $this->tree->state($this->user)['branches'][$branch]['available'];
    }
}
