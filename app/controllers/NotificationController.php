<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Models\Notification;

final class NotificationController extends Controller
{
    public function index(): void
    {
        $model = new Notification();
        $showAll = Request::query('all') === '1';

        $this->view('notifications/index', [
            'title' => 'Notificaciones',
            'notifications' => $showAll ? $model->listByUser($this->user()['id']) : $model->listUnreadByUser($this->user()['id']),
            'showAll' => $showAll,
        ]);
    }

    public function markRead(string $id): never
    {
        (new Notification())->markRead((int) $id, $this->user()['id']);
        $this->redirect('/notifications');
    }

    public function markAllRead(): never
    {
        (new Notification())->markAllRead($this->user()['id']);
        $this->redirectWithFlash('/notifications', 'success', 'Marcaste todas las notificaciones como leídas.');
    }
}
