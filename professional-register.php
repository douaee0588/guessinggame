<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/config/auth.php';
auth_start_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $user = auth_user();
    if ($user) {
        auth_redirect(auth_user_can_access_professional(auth_db(), (int)$user['id'])
            ? 'professional-workspace.php'
            : 'professional-enrollment.php');
    }
    auth_redirect('login.php?theme=platform&mode=signup&next=build');
}

// This fixed server route identifies professional enrollment; theme/next values only control presentation.
define('SYNKRA_PROFESSIONAL_REGISTRATION', true);
$_GET['theme'] = 'platform';
$_GET['mode'] = 'signup';
$_GET['next'] = 'build';
$_POST['theme'] = 'platform';
$_POST['next'] = 'build';
$_POST['action'] = 'signup';
require __DIR__ . '/login.php';
