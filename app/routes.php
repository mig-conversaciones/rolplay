<?php

declare(strict_types=1);

use App\Core\Router;

/** @var Router $router */

$router->get('/', 'AuthController', 'home');
$router->get('/login', 'AuthController', 'showLogin');
$router->post('/login', 'AuthController', 'login');
$router->get('/register', 'AuthController', 'showRegister');
$router->post('/register', 'AuthController', 'register');
$router->post('/logout', 'AuthController', 'logout');

$router->group('auth', static function (Router $router): void {
    // Escenarios y partidas
    $router->get('/scenarios', 'ScenarioController', 'index');
    $router->get('/scenarios/{id}', 'ScenarioController', 'show');
    $router->post('/api/scenarios/{id}/start', 'PlayerController', 'start');
    $router->get('/api/sessions/{id}', 'PlayerController', 'state');
    $router->post('/api/sessions/{id}/decisions', 'PlayerController', 'decide');
    $router->post('/api/sessions/{id}/steps', 'PlayerController', 'extend');

    $router->post('/learner/programs/{id}/start-dynamic', 'SessionController', 'startDynamic');
    $router->get('/sessions/{id}/play', 'SessionController', 'play');
    $router->post('/api/sessions/{id}/stages', 'SessionController', 'submitDecision');
    $router->get('/sessions/{id}/results', 'SessionController', 'results');
    $router->get('/sessions/{id}', 'SessionController', 'show');
    $router->post('/sessions/{id}/delete', 'SessionController', 'delete');

    // Perfil
    $router->get('/profile', 'ProfileController', 'show');
    $router->post('/profile/update', 'ProfileController', 'update');
    $router->post('/profile/password', 'ProfileController', 'updatePassword');
    $router->get('/profile/scenarios/{id}/history', 'ProfileController', 'scenarioHistory');

    // Notificaciones
    $router->get('/notifications', 'NotificationController', 'index');
    $router->post('/notifications/read-all', 'NotificationController', 'markAllRead');
    $router->post('/notifications/{id}/read', 'NotificationController', 'markRead');

    // Rutas y programas para aprendices
    $router->get('/routes', 'RouteController', 'learnerIndex');
    $router->get('/routes/{id}', 'RouteController', 'learnerShow');
    $router->post('/routes/{id}/expeditions', 'ExpeditionController', 'start');
    $router->get('/expeditions/{id}', 'ExpeditionController', 'show');
    $router->get('/expeditions/{id}/play', 'ExpeditionController', 'play');
    $router->post('/expeditions/{id}/choose', 'ExpeditionController', 'choose');
    $router->post('/expeditions/{id}/pause', 'ExpeditionController', 'finishPause');
    $router->post('/expeditions/{id}/abandon', 'ExpeditionController', 'abandon');
    $router->post('/expeditions/{id}/swap', 'ExpeditionController', 'swap');
    $router->post('/api/expeditions/{id}/case', 'ExpeditionController', 'resume');
    $router->post('/api/expeditions/{id}/hint', 'ExpeditionController', 'hint');
    $router->get('/skills', 'GameController', 'skills');
    $router->post('/skills', 'GameController', 'unlock');
    $router->get('/avatar', 'GameController', 'avatar');
    $router->post('/avatar', 'GameController', 'saveAvatar');
    $router->get('/learner/programs', 'ProgramController', 'learnerIndex');

    // Logros
    $router->get('/achievements', 'AchievementController', 'index');
    $router->get('/achievements/ranking', 'AchievementController', 'ranking');
    $router->get('/achievements/{id}', 'AchievementController', 'show');
});

$router->group('role:instructor,admin', static function (Router $router): void {
    $router->post('/scenarios/{id}/delete', 'ScenarioController', 'delete');
    $router->get('/scenarios/{id}/review', 'ScenarioReviewController', 'show');
    $router->get('/scenarios/{id}/edit', 'ScenarioReviewController', 'edit');
    $router->post('/scenarios/{id}', 'ScenarioReviewController', 'update');
    $router->post('/scenarios/{id}/approve', 'ScenarioReviewController', 'approve');
    $router->post('/scenarios/{id}/hide', 'ScenarioReviewController', 'hide');

    $router->get('/instructor', 'InstructorController', 'dashboard');
    $router->get('/instructor/aprendices', 'InstructorController', 'learners');
    $router->get('/instructor/aprendices/{id}/edit', 'InstructorController', 'editLearner');
    $router->post('/instructor/aprendices/{id}', 'InstructorController', 'updateLearner');
    $router->get('/instructor/reports/individual/{id}', 'InstructorController', 'individualReport');
    $router->get('/instructor/reports/group', 'InstructorController', 'groupReport');

    $router->get('/instructor/routes', 'RouteController', 'index');
    $router->get('/instructor/routes/create', 'RouteController', 'create');
    $router->post('/instructor/routes', 'RouteController', 'store');
    $router->get('/instructor/routes/{id}/edit', 'RouteController', 'edit');
    $router->post('/instructor/routes/{id}', 'RouteController', 'update');
    $router->get('/instructor/routes/{id}', 'RouteController', 'show');
    $router->get('/instructor/routes/{id}/expeditions', 'ExpeditionReportController', 'route');
    $router->get('/instructor/routes/{id}/expeditions/pdf', 'ExpeditionReportController', 'routePdf');
    $router->get('/instructor/routes/{id}/expeditions/{user}', 'ExpeditionReportController', 'learner');
    $router->get('/instructor/routes/{id}/expeditions/{user}/pdf', 'ExpeditionReportController', 'learnerPdf');

    $router->get('/instructor/programs', 'ProgramController', 'index');
    $router->get('/instructor/programs/create', 'ProgramController', 'create');
    $router->post('/instructor/programs', 'ProgramController', 'store');
    $router->get('/instructor/programs/{id}', 'ProgramController', 'show');
    $router->get('/instructor/programs/{id}/download-pdf', 'ProgramController', 'downloadPdf');
    $router->post('/instructor/programs/{id}/analyze', 'ProgramController', 'analyze');
    $router->post('/api/programs/{id}/scenarios', 'ProgramController', 'saveGeneratedScenario');
    $router->post('/instructor/programs/{id}/delete', 'ProgramController', 'delete');

    $router->get('/achievements/manage', 'AchievementController', 'manage');
    $router->get('/achievements/create', 'AchievementController', 'create');
    $router->post('/achievements', 'AchievementController', 'store');
    $router->get('/achievements/{id}/edit', 'AchievementController', 'edit');
    $router->post('/achievements/{id}', 'AchievementController', 'update');
    $router->post('/achievements/{id}/delete', 'AchievementController', 'delete');
});

$router->group('role:admin', static function (Router $router): void {
    $router->get('/admin', 'AdminController', 'dashboard');
    $router->get('/admin/users', 'AdminController', 'users');
    $router->get('/admin/users/create', 'AdminController', 'createUser');
    $router->post('/admin/users', 'AdminController', 'storeUser');
    $router->get('/admin/users/{id}/edit', 'AdminController', 'editUser');
    $router->post('/admin/users/{id}', 'AdminController', 'updateUser');
    $router->post('/admin/users/{id}/delete', 'AdminController', 'deleteUser');
    $router->get('/admin/scenarios', 'AdminController', 'scenarios');
    $router->post('/admin/scenarios/{id}/toggle', 'AdminController', 'toggleScenario');
    $router->get('/admin/settings', 'AdminController', 'settings');
    $router->post('/admin/settings', 'AdminController', 'saveSettings');
    $router->post('/admin/settings/action', 'AdminController', 'settingsAction');
    $router->get('/admin/logs', 'AdminController', 'logs');
});
