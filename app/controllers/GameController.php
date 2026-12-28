<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\UserMessageException;
use App\Models\PlayerProfile;
use App\Services\AvatarCatalog;
use App\Services\SessionCompletionService;
use App\Services\SkillTree;

/** Árbol de habilidades y personaje: acompañan a la persona en todas sus expediciones. */
final class GameController extends Controller
{
    public function skills(): void
    {
        $tree = (new SkillTree())->state($this->user()['id']);
        $new = Request::query('nueva');
        $this->view('expeditions/skills', [
            'title' => 'Árbol de habilidades',
            'tree' => $tree,
            'unlocked' => in_array($new, $tree['owned'], true) ? $new : '',
            'back' => $this->back(),
        ], 'game');
    }

    public function unlock(): never
    {
        $perk = (string) Request::post('perk');
        $from = self::from(Request::post('desde'));
        try {
            (new SkillTree())->unlock($this->user()['id'], $perk);
        } catch (UserMessageException $error) {
            $this->redirectWithFlash('/skills' . ($from === '' ? '' : '?desde=' . $from), 'error', $error->getMessage());
        }
        $unlocked = (new SessionCompletionService())->award($this->user()['id']);
        if ($unlocked !== []) {
            $this->flash('success', (count($unlocked) === 1 ? 'Nuevo logro: ' : 'Nuevos logros: ') . implode(', ', array_column($unlocked, 'name')) . '.');
        }
        $this->redirect('/skills?nueva=' . $perk . ($from === '' ? '' : '&desde=' . $from));
    }

    public function avatar(): void
    {
        $userId = $this->user()['id'];
        $this->view('expeditions/avatar', [
            'title' => 'Mi personaje',
            'locked' => AvatarCatalog::locked($userId),
            'isNew' => (new PlayerProfile())->avatar($userId) === null,
            'back' => $this->back(),
        ], 'game');
    }

    public function saveAvatar(): never
    {
        $userId = $this->user()['id'];
        $avatar = AvatarCatalog::clean($_POST, AvatarCatalog::locked($userId));
        $from = self::from(Request::post('desde'));
        if ($avatar === null) {
            $this->redirectWithFlash('/avatar' . ($from === '' ? '' : '?desde=' . $from), 'error', 'No pudimos guardar tu personaje. Elige una opción en cada grupo.');
        }
        (new PlayerProfile())->saveAvatar($userId, $avatar);
        $this->redirectWithFlash(self::path($from), 'success', 'Tu personaje quedó guardado.');
    }

    /** @return array{from: string, path: string} */
    private function back(): array
    {
        $from = self::from(Request::query('desde'));

        return ['from' => $from, 'path' => self::path($from)];
    }

    /** De dónde viene la persona: "ruta-3" o "expedicion-8". Nunca se acepta una dirección escrita. */
    private static function from(string $value): string
    {
        return preg_match('/^(ruta|expedicion)-\d{1,9}$/', $value) === 1 ? $value : '';
    }

    private static function path(string $from): string
    {
        [$kind, $id] = [...explode('-', $from), ''];

        return $from === '' ? '/routes' : ($kind === 'ruta' ? "/routes/{$id}" : "/expeditions/{$id}");
    }
}
