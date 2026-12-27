<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Validator;
use App\Models\Achievement;
use App\Models\SystemSetting;

final class AchievementController extends Controller
{
    private readonly Achievement $achievements;

    public function __construct()
    {
        $this->achievements = new Achievement();
    }

    public function index(): void
    {
        if (SystemSetting::get('gamification_achievements_enabled', '1') !== '1') {
            $this->redirectWithFlash('/scenarios', 'warning', 'Los logros están desactivados por ahora.');
        }

        $list = $this->achievements->getAllWithUserStatus($this->user()['id']);
        $grouped = [];
        foreach ($list as $achievement) {
            $grouped[$achievement['category'] ?? 'general'][] = $achievement;
        }

        $this->view('achievements/index', [
            'title' => 'Mis logros',
            'achievements' => $grouped,
            'total' => count($list),
            'unlocked' => count(array_filter($list, static fn(array $a): bool => (bool) $a['is_unlocked'])),
        ]);
    }

    public function ranking(): void
    {
        if (SystemSetting::get('gamification_ranking_enabled', '1') !== '1') {
            $this->redirectWithFlash('/scenarios', 'warning', 'El ranking está desactivado por ahora.');
        }

        $skill = Request::query('skill');
        $skills = $this->achievements->rankableSkills();
        $type = match (true) {
            $skill !== '' && in_array($skill, $skills, true) => 'skill',
            Request::query('type') === 'dynamic' => 'dynamic',
            default => 'general',
        };
        $ranking = match ($type) {
            'skill' => $this->achievements->rankingBySkill($skill, 50),
            'dynamic' => $this->achievements->rankingByDynamicSessions(50),
            default => $this->achievements->rankingByPoints(50),
        };
        $position = array_search($this->user()['id'], array_map(static fn(array $r): int => (int) $r['id'], $ranking), true);

        $this->view('achievements/ranking', [
            'title' => 'Ranking',
            'ranking' => $ranking,
            'type' => $type,
            'skill' => $type === 'skill' ? $skill : '',
            'skills' => $skills,
            'position' => $position === false ? null : $position + 1,
        ]);
    }

    public function show(string $id): void
    {
        $achievement = $this->achievements->findById((int) $id) ?? $this->notFound('No encontramos este logro.');
        $this->view('achievements/show', [
            'title' => $achievement['name'],
            'achievement' => $achievement,
            'isUnlocked' => $this->achievements->hasUnlocked($this->user()['id'], (int) $id),
        ]);
    }

    public function manage(): void
    {
        $this->view('achievements/manage', ['title' => 'Gestionar logros', 'achievements' => $this->achievements->getAll(), 'stats' => $this->achievements->getStats()]);
    }

    public function create(): void
    {
        $this->form(null);
    }

    public function store(): void
    {
        [$data, $errors] = $this->input();
        if ($errors !== []) {
            $this->form(null, $data, $errors);
            return;
        }

        $this->achievements->create($data);
        $this->redirectWithFlash('/achievements/manage', 'success', 'El logro quedó creado.');
    }

    public function edit(string $id): void
    {
        $achievement = $this->achievements->findById((int) $id) ?? $this->notFound('No encontramos este logro.');
        $this->form((int) $id, $achievement);
    }

    public function update(string $id): void
    {
        $this->achievements->findById((int) $id) ?? $this->notFound('No encontramos este logro.');
        [$data, $errors] = $this->input();
        if ($errors !== []) {
            $this->form((int) $id, $data, $errors);
            return;
        }

        $this->achievements->update((int) $id, $data);
        $this->redirectWithFlash('/achievements/manage', 'success', 'Los cambios del logro quedaron guardados.');
    }

    public function delete(string $id): never
    {
        $this->achievements->deactivate((int) $id);
        $this->redirectWithFlash('/achievements/manage', 'success', 'El logro quedó desactivado. Quien ya lo tenía lo conserva.');
    }

    /** @return array{0: array<string, mixed>, 1: array<string, list<string>>} */
    private function input(): array
    {
        $data = [
            'name' => Request::post('name'),
            'description' => Request::post('description'),
            'icon' => Request::post('icon'),
            'category' => Request::post('category'),
            'requirement_type' => Request::post('requirement_type'),
            'requirement_value' => Request::postInt('requirement_value'),
            'points' => Request::postInt('points', -1),
            'is_active' => isset($_POST['is_active']),
        ];
        $errors = Validator::validate($data, [
            'name' => 'required|min:3|max:100',
            'description' => 'required|min:10|max:255',
            'requirement_value' => 'between:1,100000',
            'points' => 'between:0,10000',
        ]);
        foreach (['icon' => Achievement::ICONS, 'category' => Achievement::CATEGORIES, 'requirement_type' => array_keys(Achievement::REQUIREMENTS)] as $field => $allowed) {
            if (!in_array($data[$field], $allowed, true)) {
                $errors[$field][] = 'Elige una opción de la lista.';
            }
        }

        return [$data, $errors];
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, list<string>> $errors
     */
    private function form(?int $id, array $data = [], array $errors = []): void
    {
        if ($errors !== []) {
            http_response_code(422);
        }
        $this->view('achievements/form', [
            'title' => $id === null ? 'Crear logro' : 'Editar logro',
            'achievementId' => $id,
            'old' => $data,
            'errors' => $errors,
        ]);
    }
}
