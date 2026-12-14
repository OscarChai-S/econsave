<?php
// URL: /account   (any logged-in user: profile, password, delivery addresses and recent orders)
function account_index() {
    require_login();
    $userId = (int)$_SESSION['user']['id'];
    $me = user_find($userId);
    if ($me === false) db_fail();
    if (!$me) redirect('/auth/logout');

    $profileErrors = [];
    $photoErrors = [];
    $passwordErrors = [];
    $old = ['full_name' => $me['full_name'], 'phone' => $me['phone']];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        if (post_str('form') === 'profile') {
            $old = post_fields(['full_name', 'phone']);
            $phone = normalize_phone($old['phone']);
            if (!valid_person_name($old['full_name'])) $profileErrors['full_name'] = 'Enter your full name (2 to 60 letters).';
            if ($error = phone_validation_error($phone)) $profileErrors['phone'] = $error;
            if (!$profileErrors) {
                if (!user_update_profile($me['id'], $old['full_name'], $phone)) db_fail();
                $_SESSION['user']['name'] = $old['full_name'];
                notice('Profile saved.');
                redirect('/account');
            }
        } elseif (post_str('form') === 'photo') {
            $photo = null;
            if (post_str('photo_action') !== 'remove') {
                [$photo, $photoError] = save_profile_photo($_FILES['profile_photo'] ?? null);
                if ($photoError) $photoErrors['profile_photo'] = $photoError;
            }
            if (!$photoErrors) {
                [$saved, $previousPhoto] = user_replace_photo($userId, $photo);
                if (!$saved) {
                    delete_profile_photo($photo);
                    $photoErrors['profile_photo'] = 'The photo could not be updated. Your previous photo has been kept.';
                } else {
                    delete_profile_photo($previousPhoto);
                    $_SESSION['user']['profile_photo'] = $photo;
                    notice($photo === null ? 'Profile photo removed.' : 'Profile photo saved.');
                    redirect('/account#profile-photo');
                }
            }
        } elseif (post_str('form') === 'password') {
            $current = post_raw('current_password');
            $new     = post_raw('new_password');
            $confirm = post_raw('confirm_password');
            if (!password_verify($current, $me['password_hash'])) $passwordErrors['current_password'] = 'That is not your current password.';
            if ($error = account_password_error($new)) $passwordErrors['new_password'] = $error;
            if ($confirm !== $new) $passwordErrors['confirm_password'] = 'Passwords do not match.';
            if (!$passwordErrors) {
                $changeError = account_change_password($userId, $current, $new);
                if ($changeError) $passwordErrors['new_password'] = $changeError;
                else {
                    notice('Password changed.');
                    redirect('/account');
                }
            }
        }
    }

    $orders = orders_for_user($userId, 3);
    $addresses = address_list($userId);
    if ($orders === false || $addresses === false) db_fail();

    // After a failed address form we show the pop-up again with the errors
    $addressForm = $_SESSION['address_form'] ?? null;
    unset($_SESSION['address_form']);

    render('account/index', [
        'title' => 'My account', 'me' => $me, 'old' => $old, 'orders' => $orders,
        'profileErrors' => $profileErrors, 'passwordErrors' => $passwordErrors,
        'photoErrors' => $photoErrors,
        'addresses' => $addresses, 'addressForm' => $addressForm,
        'next' => (get_str('next') === 'checkout') ? 'checkout' : '',
    ]);
}

function account_photo($id = '') {
    require_login();
    if (!ctype_digit((string)$id) || (int)$id < 1
        || ((int)$id !== (int)$_SESSION['user']['id'] && $_SESSION['user']['role'] !== 'admin')) {
        home_not_found();
        return;
    }
    $user = user_find((int)$id);
    if ($user === false) db_fail();
    $path = profile_photo_path($user['profile_photo'] ?? null);
    $stream = $path ? @fopen($path, 'rb') : false;
    if (!$stream) {
        home_not_found();
        return;
    }
    $types = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
    header('Content-Type: ' . $types[pathinfo($path, PATHINFO_EXTENSION)]);
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: inline; filename="profile.' . pathinfo($path, PATHINFO_EXTENSION) . '"');
    header('Cache-Control: private, no-store');
    session_write_close();
    fpassthru($stream);
    fclose($stream);
}

// Form post: add or edit one address (id 0 = a new one).
function account_address_save() {
    require_login();
    post_only();
    $userId = (int)$_SESSION['user']['id'];
    $id   = (int)post_str('id');
    $next = (post_str('next') === 'checkout') ? 'checkout' : '';
    $back = '/account' . ($next ? '?next=checkout' : '') . '#addresses';

    $data = post_fields(['label', 'recipient', 'phone', 'line', 'city', 'postcode']);
    $errors = address_validate($data);
    if ($errors) {
        $_SESSION['address_form'] = ['old' => $data + ['id' => $id], 'errors' => $errors];
        redirect($back);
    }
    $data['phone'] = normalize_phone($data['phone']);

    if ($id > 0) {
        $existing = address_find($id, $userId);
        if ($existing === false) db_fail();
        if (!$existing) { notice('That address was not found.', 'error'); redirect($back); }
        if (!address_update($id, $userId, $data)) db_fail();
        notice('Address updated.');
    } else {
        $count = address_count($userId);
        if ($count === false) db_fail();
        if ($count >= MAX_ADDRESSES) {
            notice('You can save up to ' . MAX_ADDRESSES . ' addresses. Delete one first.', 'error');
            redirect($back);
        }
        if (!address_create($userId, $data)) db_fail();
        notice('Address saved.');
    }
    redirect($next === 'checkout' ? '/order/checkout' : '/account#addresses');
}

// Form post: choose which saved address is used for delivery.
function account_address_default() {
    require_login();
    post_only();
    $userId = (int)$_SESSION['user']['id'];
    $next = (post_str('next') === 'checkout') ? 'checkout' : '';
    $address = address_find((int)post_str('id'), $userId);
    if ($address === false) db_fail();
    if (!$address) {
        notice('That address was not found.', 'error');
        redirect('/account#addresses');
    }
    if (!address_set_default($address['id'], $userId)) db_fail();
    notice('"' . $address['label'] . '" is now your delivery address.');
    redirect($next === 'checkout' ? '/order/checkout' : '/account#addresses');
}

// Form post: delete one address.
function account_address_delete() {
    require_login();
    post_only();
    if (!address_delete((int)post_str('id'), (int)$_SESSION['user']['id'])) db_fail();
    notice('Address deleted.');
    redirect('/account#addresses');
}
