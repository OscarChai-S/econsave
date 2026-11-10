<?php

function support_topics() {
    return ['order' => 'Order', 'delivery' => 'Delivery', 'account' => 'Account', 'product' => 'Product'];
}

function support_index() {
    $old = ['email' => $_SESSION['user']['email'] ?? $_SESSION['user']['contact_email'] ?? '', 'topic' => 'order', 'message' => ''];
    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        foreach ($old as $key => $value) $old[$key] = post_str($key);
        $emailError = email_validation_error($old['email']);
        if ($emailError) $errors['email'] = $emailError;
        if (!array_key_exists($old['topic'], support_topics())) $errors['topic'] = 'Choose what you need help with.';
        if (strlen($old['message']) < 20 || strlen($old['message']) > 2000) $errors['message'] = 'Describe the problem in 20 to 2,000 characters.';
        if (!$errors) {
            $requesterHash = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '');
            $recent = db_query('SELECT COUNT(*) AS n FROM support_messages WHERE requester_hash = ? AND created_at > CURRENT_TIMESTAMP() - INTERVAL 1 HOUR', 's', [$requesterHash]);
            if ($recent === false) {
                $errors['form'] = 'The help inbox is temporarily unavailable. Your message is still here; please try again later.';
            } elseif ((int)$recent[0]['n'] >= 5) {
                $errors['form'] = 'You have sent several requests. Please wait an hour before sending another.';
            } elseif (db_query('INSERT INTO support_messages (user_id, email, topic, message, requester_hash) VALUES (?, ?, ?, ?, ?)', 'issss', [$_SESSION['user']['id'] ?? null, $old['email'], $old['topic'], $old['message'], $requesterHash])) {
                account_notify_admin('Econsave support request', '/support/inbox');
                notice('Help request #' . db_insert_id() . ' saved. The store team can review it in their support inbox.');
                redirect('/support');
            } else {
                $errors['form'] = 'Your request could not be saved. Your message is still here; please try again.';
            }
        }
    }
    render('support/index', ['title' => 'Help and support', 'old' => $old, 'errors' => $errors]);
}

function support_inbox() {
    require_role(['admin']);
    $resolved = get_str('status') === 'resolved';
    $q = get_str('q');
    $topic = get_str('topic');
    $topics = support_topics();
    if (!array_key_exists($topic, $topics)) $topic = '';
    $page = max(1, (int)get_str('page'));
    $where = ['resolved_at IS ' . ($resolved ? 'NOT ' : '') . 'NULL'];
    $types = '';
    $params = [];
    if ($topic !== '') {
        $where[] = 'topic = ?';
        $types .= 's';
        $params[] = $topic;
    }
    if ($q !== '') {
        $where[] = "(email LIKE ? ESCAPE '!' OR topic LIKE ? ESCAPE '!' OR message LIKE ? ESCAPE '!')";
        $search = '%' . strtr($q, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $types .= 'sss';
        array_push($params, $search, $search, $search);
    }
    $messages = db_query('SELECT * FROM support_messages WHERE ' . implode(' AND ', $where) . ' ORDER BY id DESC LIMIT 51 OFFSET ' . (($page - 1) * 50), $types, $params);
    if ($messages === false) db_fail();
    $hasMore = count($messages) > 50;
    render('support/inbox', ['title' => 'Support inbox', 'messages' => array_slice($messages, 0, 50), 'resolved' => $resolved, 'page' => $page, 'hasMore' => $hasMore, 'q' => $q, 'topic' => $topic, 'topics' => $topics]);
}

function support_resolve() {
    require_role(['admin']);
    post_only();
    if (!db_query('UPDATE support_messages SET resolved_at = UTC_TIMESTAMP() WHERE id = ? AND resolved_at IS NULL', 'i', [(int)post_str('id')])) db_fail();
    notice('Request marked as resolved.');
    back_to('/support/inbox');
}
