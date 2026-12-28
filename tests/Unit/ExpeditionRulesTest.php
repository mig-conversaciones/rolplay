<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ExpeditionMapBuilder;
use App\Services\ExpeditionRules;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

final class ExpeditionRulesTest extends TestCase
{
    public function testCadaDecisionMueveLaConfianza(): void
    {
        $none = ExpeditionRules::newPerks();

        self::assertSame(85, ExpeditionRules::decide(80, 'good', $none)['confidence']);
        self::assertSame(68, ExpeditionRules::decide(80, 'neutral', $none)['confidence']);
        self::assertSame(50, ExpeditionRules::decide(80, 'bad', $none)['confidence']);
        self::assertSame(2, ExpeditionRules::decide(98, 'good', $none)['delta']);
        self::assertSame(0, ExpeditionRules::decide(10, 'bad', $none)['confidence']);
    }

    public function testLaConfianzaPerdidaNoSeRecupera(): void
    {
        $perks = ExpeditionRules::newPerks('segunda_oportunidad', 'celebrar_logros', 'apoyo_mutuo');

        self::assertSame(0, ExpeditionRules::decide(0, 'good', $perks)['confidence']);
        self::assertSame(0, ExpeditionRules::afterPause(0, $perks));
        self::assertSame(0, ExpeditionRules::afterCase(0, 100, $perks));
    }

    public function testLasAyudasDeUnSoloUsoNoSeRepiten(): void
    {
        $first = ExpeditionRules::decide(80, 'bad', ExpeditionRules::newPerks('serenidad'));
        self::assertSame(-15, $first['delta']);
        self::assertSame(-30, ExpeditionRules::decide(65, 'bad', $first['perks'])['delta']);

        $saved = ExpeditionRules::decide(10, 'bad', ExpeditionRules::newPerks('segunda_oportunidad'));
        self::assertSame(25, $saved['confidence']);
        self::assertSame(0, ExpeditionRules::decide(25, 'bad', $saved['perks'])['confidence']);
    }

    public function testLasAyudasPermanentes(): void
    {
        self::assertSame(-6, ExpeditionRules::decide(80, 'neutral', ExpeditionRules::newPerks('aplomo'))['delta']);
        self::assertSame(70, ExpeditionRules::afterPause(50, ExpeditionRules::newPerks()));
        self::assertSame(80, ExpeditionRules::afterPause(50, ExpeditionRules::newPerks('apoyo_mutuo')));
        self::assertSame(60, ExpeditionRules::afterCase(50, 80, ExpeditionRules::newPerks('celebrar_logros')));
        self::assertSame(50, ExpeditionRules::afterCase(50, 79.9, ExpeditionRules::newPerks('celebrar_logros')));
    }

    public function testLaExperienciaDependeDelNivelYDeLaRepeticion(): void
    {
        $skills = ['comunicacion' => 80.0, 'Empatía' => 50.0, 'Creatividad' => 50.0, 'liderazgo' => 0.0];

        self::assertSame(['comunicacion' => 8, 'libre' => 10], ExpeditionRules::experience($skills, 'basico', false));
        self::assertSame(['comunicacion' => 24, 'libre' => 30], ExpeditionRules::experience($skills, 'avanzado', false));
        self::assertSame(['comunicacion' => 12, 'libre' => 15], ExpeditionRules::experience($skills, 'avanzado', true));
        self::assertSame(['liderazgo' => 3, 'libre' => 2], ExpeditionRules::addExperience(['liderazgo' => 1], ['liderazgo' => 2, 'libre' => 2]));
    }

    public function testElMapaNoRepiteCasosYRespetaLaDificultad(): void
    {
        for ($seed = 0; $seed < 200; $seed++) {
            $map = self::builder($seed)->build(self::scenarios(4, 4, 2));
            $ids = self::ids($map);

            self::assertCount(5, $map);
            self::assertSame($ids, array_values(array_unique($ids)));
            self::assertCount(1, self::pauses($map));
            self::assertNotContains(0, self::pauses($map));
            self::assertCount(1, $map[4]['options']);
            foreach ($map as $index => $stop) {
                self::assertCount($index === 4 ? 1 : 2, $stop['options']);
                foreach ($stop['options'] as $option) {
                    if ($option['type'] === 'case') {
                        self::assertSame($stop['level'], ExpeditionRules::level($option['difficulty'] ?? ''));
                    }
                }
            }
        }
    }

    /** @return iterable<string, array{int, int, int}> */
    public static function smallPools(): iterable
    {
        yield 'cinco justos' => [2, 2, 1];
        yield 'solo básicos' => [5, 0, 0];
        yield 'solo avanzados' => [0, 0, 7];
        yield 'sin intermedios' => [3, 0, 3];
    }

    #[DataProvider('smallPools')]
    public function testConPocosCasosNingunaParadaQuedaVacia(int $basic, int $middle, int $advanced): void
    {
        for ($seed = 0; $seed < 50; $seed++) {
            $map = self::builder($seed)->build(self::scenarios($basic, $middle, $advanced));
            $ids = self::ids($map);
            self::assertSame($ids, array_values(array_unique($ids)));
            foreach ($map as $stop) {
                self::assertSame('case', $stop['options'][0]['type'] ?? null);
            }
        }
    }

    public function testMenosDeCincoCasosNoAlcanza(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        self::builder(1)->build(self::scenarios(4, 0, 0));
    }

    public function testSePrefierenLosCasosMenosJugados(): void
    {
        $scenarios = self::scenarios(3, 0, 0);
        self::assertSame(3, self::builder(1)->pick($scenarios, 1, [1 => 2, 2 => 1])['id'] ?? null);
    }

    public function testDosPausasConPlanB(): void
    {
        self::assertCount(2, self::pauses(self::builder(3)->build(self::scenarios(4, 4, 2), pauses: 2)));
    }

    public function testGanarExigeSuperarElCasoFinal(): void
    {
        self::assertSame('won', ExpeditionRules::outcome(1, 50.0));
        self::assertSame('lost', ExpeditionRules::outcome(100, 49.9));
        self::assertSame('lost', ExpeditionRules::outcome(0, 100.0));
        self::assertSame('won', ExpeditionRules::outcome(10, null));
    }

    /** Diez mil partidas por perfil, sin habilidades y con azar fijo. */
    public function testElEquilibrioPremiaDecidirBien(): void
    {
        $random = self::winRate(['good' => 34, 'neutral' => 33, 'bad' => 33]);
        $skilled = self::winRate(['good' => 70, 'neutral' => 20, 'bad' => 10]);

        self::assertLessThan(0.15, $random, "Al azar gana {$random}");
        self::assertGreaterThan(0.70, $skilled, "Con criterio gana {$skilled}");
    }

    public function testConElArbolCompletoElAzarSigueSinBastar(): void
    {
        $all = array_merge(...array_values(ExpeditionRules::TREE));
        $random = self::winRate(['good' => 34, 'neutral' => 33, 'bad' => 33], $all);
        $skilled = self::winRate(['good' => 70, 'neutral' => 20, 'bad' => 10], $all);

        self::assertLessThan(0.40, $random, "Al azar gana {$random}");
        self::assertGreaterThan(0.80, $skilled, "Con criterio gana {$skilled}");
    }

    public function testLasPistasSeAgotanYPuedenRecargarseAlCambiarDeNivel(): void
    {
        $stops = array_map(static fn(int $level): array => ['level' => $level], ExpeditionRules::LEVELS);
        $stops[0]['hints'] = [1 => 'liderazgo', 2 => 'comunicacion'];

        self::assertSame(0, ExpeditionRules::hintsLeft(ExpeditionRules::newPerks(), $stops, 2));
        self::assertSame(1, ExpeditionRules::hintsLeft(ExpeditionRules::newPerks('escucha_activa'), array_slice($stops, 1), 0));
        self::assertSame(0, ExpeditionRules::hintsLeft(ExpeditionRules::newPerks('escucha_activa', 'buenas_preguntas'), $stops, 2));
        $all = ExpeditionRules::newPerks('escucha_activa', 'buenas_preguntas', 'leer_ambiente');
        self::assertSame(0, ExpeditionRules::hintsLeft($all, $stops, 1));
        self::assertSame(2, ExpeditionRules::hintsLeft($all, $stops, 2));
    }

    public function testCadaAreaTieneUnEscenarioDibujado(): void
    {
        self::assertSame('salud', ExpeditionRules::place('Salud'));
        self::assertSame('oficina', ExpeditionRules::place('Astronomía'));
        self::assertSame('oficina', ExpeditionRules::place(''));
    }

    /**
     * @param array<string, int> $odds Porcentaje de cada tipo de decisión
     * @param list<string> $owned
     */
    private static function winRate(array $odds, array $owned = []): float
    {
        $random = new Randomizer(new Mt19937(2026));
        $builder = new ExpeditionMapBuilder($random);
        $scenarios = self::scenarios(4, 4, 2);
        $wins = 0;
        for ($game = 0; $game < 10_000; $game++) {
            $confidence = ExpeditionRules::CONFIDENCE;
            $perks = ExpeditionRules::newPerks(...$owned);
            $percent = 0.0;
            foreach ($builder->build($scenarios, pauses: ExpeditionRules::pauses($perks)) as $stop) {
                $path = $stop['options'][$random->getInt(0, count($stop['options']) - 1)];
                if ($path['type'] === 'pause') {
                    $confidence = ExpeditionRules::afterPause($confidence, $perks);
                    continue;
                }
                $percent = 0.0;
                for ($step = 0; $step < 3; $step++) {
                    $roll = $random->getInt(1, 100);
                    $type = $roll <= $odds['good'] ? 'good' : ($roll <= $odds['good'] + $odds['neutral'] ? 'neutral' : 'bad');
                    ['confidence' => $confidence, 'perks' => $perks] = ExpeditionRules::decide($confidence, $type, $perks);
                    $percent += ['good' => 100, 'neutral' => 40, 'bad' => 0][$type] / 3;
                }
                $confidence = ExpeditionRules::afterCase($confidence, $percent, $perks);
            }
            $wins += ExpeditionRules::outcome($confidence, $percent) === 'won' ? 1 : 0;
        }

        return $wins / 10_000;
    }

    private static function builder(int $seed): ExpeditionMapBuilder
    {
        return new ExpeditionMapBuilder(new Randomizer(new Mt19937($seed)));
    }

    /** @return list<array<string, mixed>> */
    private static function scenarios(int $basic, int $middle, int $advanced): array
    {
        $levels = [...array_fill(0, $basic, 'basico'), ...array_fill(0, $middle, 'intermedio'), ...array_fill(0, $advanced, 'avanzado')];

        return array_map(static fn(int $i, string $d): array => ['id' => $i + 1, 'title' => "Caso {$i}", 'difficulty' => $d], array_keys($levels), $levels);
    }

    /**
     * @param list<array<string, mixed>> $map
     * @return list<int>
     */
    private static function ids(array $map): array
    {
        return array_column(array_merge(...array_column($map, 'options')), 'scenario_id');
    }

    /**
     * @param list<array<string, mixed>> $map
     * @return list<int>
     */
    private static function pauses(array $map): array
    {
        return array_keys(array_filter($map, static fn(array $stop): bool => in_array('pause', array_column($stop['options'], 'type'), true)));
    }
}
