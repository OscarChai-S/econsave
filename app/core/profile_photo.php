<?php

function profile_photo_path($name) {
    if (!is_string($name) || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/D', $name)) return null;
    return dirname(APP_PATH) . '/storage/profile-photos/' . $name;
}

function profile_visual($user) {
    $photo = $user['profile_photo'] ?? null;
    $path = profile_photo_path($photo);
    if ($path && is_file($path)) {
        $url = BASE_URL . '/account/photo/' . (int)$user['id'] . '?v=' . rawurlencode($photo);
        return '<img src="' . e($url) . '" alt="" width="76" height="76" decoding="async">';
    }
    return e(initial_of($user['full_name'] ?? $user['name'] ?? ''));
}

function save_profile_photo($file) {
    if ($file === null || (is_array($file) && ($file['error'] ?? null) === UPLOAD_ERR_NO_FILE)) {
        return [null, 'Choose a photo to upload.'];
    }
    if (!is_array($file) || ($file['error'] ?? null) !== UPLOAD_ERR_OK
        || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
        return [null, 'The photo could not be uploaded. Choose a JPG, PNG or WebP file up to 2 MB.'];
    }
    $size = filesize($file['tmp_name']);
    if ($size === false || $size < 1 || $size > 2 * 1024 * 1024) return [null, 'The photo must be 2 MB or smaller.'];
    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG => ['jpg', 'image/jpeg'], IMAGETYPE_PNG => ['png', 'image/png'], IMAGETYPE_WEBP => ['webp', 'image/webp']];
    if (!$info || !isset($types[$info[2]])) return [null, 'Use a JPG, PNG or WebP photo.'];
    if ($info[0] < 1 || $info[1] < 1 || $info[0] > 4096 || $info[1] > 4096 || $info[0] * $info[1] > 16000000) {
        return [null, 'Use a photo up to 4,096 pixels per side and 16 megapixels.'];
    }
    if ((new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) !== $types[$info[2]][1]) {
        return [null, 'Use a valid JPG, PNG or WebP photo.'];
    }
    $dir = dirname(APP_PATH) . '/storage/profile-photos';
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) return [null, 'Photo storage is unavailable. Please try again later.'];
    $name = bin2hex(random_bytes(16)) . '.' . $types[$info[2]][0];
    if (!@move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) return [null, 'The photo could not be saved. Please try again later.'];
    return [$name, null];
}

function delete_profile_photo($name) {
    $path = profile_photo_path($name);
    if ($path && is_file($path) && !@unlink($path)) error_log('Econsave: an unused profile photo could not be deleted.');
}
