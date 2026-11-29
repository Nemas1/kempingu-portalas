<?php

require __DIR__ . '/actions/accounts.php';
require __DIR__ . '/actions/reservations.php';
require __DIR__ . '/actions/messages.php';
require __DIR__ . '/actions/reviews.php';
require __DIR__ . '/actions/camps.php';
require __DIR__ . '/actions/food.php';
require __DIR__ . '/mail.php';

function handle_action($action)
{
    $handlers = [
        'register' => 'register_account',
        'login' => 'login_account',
        'logout' => 'logout_account',
        'createUser' => 'create_user',
        'userRole' => 'change_user_role',
        'userStatus' => 'change_user_status',
        'reserve' => 'reserve_services',
        'approve' => 'approve_reservation',
        'cancel' => 'cancel_reservation',
        'thread' => 'start_conversation',
        'message' => 'send_message',
        'review' => 'submit_review',
        'moderate' => 'moderate_review',
        'saveCamp' => 'save_camp',
        'saveService' => 'save_service',
        'saveDish' => 'save_dish'
    ];
    if (!isset($handlers[$action])) {
        throw new RuntimeException('Nežinomas veiksmas.');
    }
    $handlers[$action]();
}
