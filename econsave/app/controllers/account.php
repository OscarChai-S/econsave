<?php
// URL: /account   (any logged-in user: profile, password and recent orders)
function account_index() {
    require_login();
    $me = user_find($_SESSION['user']['id']);
    if ($me === false) db_fail();
    if (!$me) redirect('/auth/logout');

    $profileErrors = [];
    $passwordErrors = [];
    $old = ['full_name' => $me['full_name'], 'phone' => $me['phone']];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        if (post_str('form') === 'profile') {
            $old['full_name'] = post_str('full_name');
            $old['phone']     = post_str('phone');
            $phone = preg_replace('/[\s-]/', '', $old['phone']);
            if (!preg_match('/^\p{L}[\p{L}\s.\'-]{1,59}$/u', $old['full_name'])) $profileErrors['full_name'] = 'Enter your full name (2 to 60 letters).';
            if (!preg_match('/^(\+?60|0)1\d{8,9}$/', $phone))                    $profileErrors['phone'] = 'Enter a valid Malaysian mobile number.';
            if (!$profileErrors) {
                if (!user_update_profile($me['id'], $old['full_name'], $phone)) db_fail();
                $_SESSION['user']['name'] = $old['full_name'];
                notice('Profile saved.');
                redirect('/account');
            }
        } elseif (post_str('form') === 'password') {
            $current = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
            $new     = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
            $confirm = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
            if (!password_verify($current, $me['password_hash'])) $passwordErrors['current_password'] = 'That is not your current password.';
            if (strlen($new) < 8 || strlen($new) > 72 || !preg_match('/[A-Z]/', $new) || !preg_match('/[a-z]/', $new) || !preg_match('/\d/', $new)) {
                $passwordErrors['new_password'] = 'Use 8 to 72 characters with an upper-case letter, a lower-case letter and a number.';
            }
            if ($confirm !== $new) $passwordErrors['confirm_password'] = 'Passwords do not match.';
            if (!$passwordErrors) {
                if (!user_set_password($me['id'], password_hash($new, PASSWORD_DEFAULT))) db_fail();
                notice('Password changed.');
                redirect('/account');
            }
        }
    }

    $orders = orders_for_user($me['id'], 3);
    if ($orders === false) db_fail();
    render('account/index', ['title' => 'My account', 'me' => $me, 'old' => $old, 'orders' => $orders,
                             'profileErrors' => $profileErrors, 'passwordErrors' => $passwordErrors]);
}
