<?php

function registration_store($operation) {
    if (!is_dir(REGISTRATION_STORAGE) && !@mkdir(REGISTRATION_STORAGE, 0700, true)) return false;
    $path = REGISTRATION_STORAGE . '/pending.json';
    $handle = @fopen($path, 'c+');
    if (!$handle) return false;
    @chmod($path, 0600);
    try {
        if (!flock($handle, LOCK_EX)) return false;
        $contents = stream_get_contents($handle);
        $state = $contents === '' ? ['drafts' => [], 'requests' => []] : json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($state['drafts'] ?? null) || !is_array($state['requests'] ?? null)) return false;
        $now = time();
        foreach ($state['drafts'] as $id => $draft) {
            if ($draft['expires_at'] <= $now) unset($state['drafts'][$id]);
        }
        $state['requests'] = array_values(array_filter($state['requests'], function ($request) use ($now) {
            return $request['created_at'] > $now - 3600;
        }));
        $result = $operation($state);
        $encoded = json_encode($state, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if ($encoded !== $contents) {
            rewind($handle);
            if (fwrite($handle, $encoded) !== strlen($encoded) || !ftruncate($handle, strlen($encoded)) || !fflush($handle)) {
                error_log('Econsave registration: private staging storage could not be saved.');
                return false;
            }
        }
        return $result;
    } catch (Throwable $error) {
        error_log('Econsave registration: private staging operation failed.');
        return false;
    } finally {
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}

function registration_find($id) {
    if (!is_string($id) || !preg_match('/^[a-f0-9]{64}$/D', $id) || !is_file(REGISTRATION_STORAGE . '/pending.json')) return null;
    return registration_store(function (&$state) use ($id) {
        return $state['drafts'][$id] ?? null;
    });
}

function registration_login_candidates($identifier) {
    if (!is_file(REGISTRATION_STORAGE . '/pending.json')) return [];
    return registration_store(function (&$state) use ($identifier) {
        $matches = [];
        foreach ($state['drafts'] as $id => $draft) {
            if ($draft['username'] === $identifier || $draft['email'] === $identifier) {
                $matches[] = ['registration_id' => $id, 'password_hash' => $draft['password_hash']];
            }
        }
        return $matches;
    }) ?: [];
}

function registration_send(&$state, $id, &$draft) {
    $now = time();
    $requester = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'local-operator');
    $emailHash = hash('sha256', $draft['email']);
    $recent = array_filter($state['requests'], function ($request) use ($id, $requester, $emailHash) {
        return $request['registration_id'] === $id || $request['requester_hash'] === $requester || $request['email_hash'] === $emailHash;
    });
    if (count($recent) >= 5) return 'Too many verification requests. Try again in one hour.';
    foreach ($recent as $request) {
        if (($request['registration_id'] === $id || $request['email_hash'] === $emailHash) && $request['created_at'] > $now - 60) {
            return 'Wait 60 seconds before requesting another verification email.';
        }
    }
    $state['requests'][] = ['registration_id' => $id, 'requester_hash' => $requester, 'email_hash' => $emailHash, 'created_at' => $now];
    $token = bin2hex(random_bytes(32));
    $body = "Verify your email within 30 minutes to finish creating your Econsave account:\n\n"
        . PASSWORD_RESET_ORIGIN . '/account/verify?token=' . $token
        . "\n\nYour account is created only after you confirm this link. If you did not request this, ignore it.";
    if (!app_send_mail($draft['email'], 'Verify your Econsave email', $body)) {
        return 'Could not send the verification email. Your account has not been created. Please try again later.';
    }
    $draft['token_hash'] = hash('sha256', $token);
    $draft['token_expires_at'] = $now + 1800;
    $draft['expires_at'] = $now + 3600;
    return null;
}

function registration_start($details) {
    if ($problem = mail_problem()) return [null, $problem . ' Your account has not been created.'];
    $result = registration_store(function (&$state) use ($details) {
        $id = bin2hex(random_bytes(32));
        $draft = [
            'username' => $details['username'], 'full_name' => $details['full_name'],
            'email' => $details['email'], 'phone' => $details['phone'], 'password_hash' => $details['password_hash'],
        ];
        $error = registration_send($state, $id, $draft);
        if ($error) return [null, $error];
        $state['drafts'][$id] = $draft;
        return [$id, null];
    });
    return $result === false ? [null, 'Could not prepare signup verification. Your account has not been created. Please try again later.'] : $result;
}

function registration_request($id, $email = null, $password = '') {
    if ($problem = mail_problem()) return $problem . ' Your account has not been created.';
    $result = registration_store(function (&$state) use ($id, $email, $password) {
        $draft = $state['drafts'][$id] ?? null;
        if (!$draft) return 'This signup has expired or is already completed. Start signup again or log in.';
        if ($email !== null) {
            if ($error = email_validation_error($email)) return $error;
            if (!password_verify($password, $draft['password_hash'])) return 'Check your current password and email.';
            if ($email === $draft['email']) return 'Enter a different email address.';
            $existing = user_find_by_email($email);
            if ($existing === false) return db_error_message();
            if ($existing) return 'This email address cannot be used.';
            $draft['email'] = $email;
        }
        $error = registration_send($state, $id, $draft);
        if ($error) return $error;
        $state['drafts'][$id] = $draft;
        return null;
    });
    return $result === false ? 'Could not prepare signup verification. Your account has not been created. Please try again later.' : $result;
}

function registration_consume($token) {
    if (!preg_match('/^[a-f0-9]{64}$/D', $token) || !is_file(REGISTRATION_STORAGE . '/pending.json')) return false;
    $created = false;
    registration_store(function (&$state) use ($token, &$created) {
        $hash = hash('sha256', $token);
        foreach ($state['drafts'] as $id => $draft) {
            if (!hash_equals($draft['token_hash'], $hash) || $draft['token_expires_at'] <= time()) continue;
            if (!db_begin()) return false;
            if (!user_create_customer($draft['full_name'], $draft['username'], $draft['email'], $draft['phone'], $draft['password_hash'])) {
                db_rollback();
                return false;
            }
            $userId = db_insert_id();
            if (!account_event('customer_email_verified', $userId) || !db_commit()) {
                db_rollback();
                return false;
            }
            $created = true;
            foreach ($state['drafts'] as $otherId => $other) {
                if ($other['username'] === $draft['username'] || $other['email'] === $draft['email']) unset($state['drafts'][$otherId]);
            }
            return true;
        }
        return false;
    });
    return $created;
}
