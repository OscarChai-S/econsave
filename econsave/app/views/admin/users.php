<?php
$filters = ['' => 'All', 'customer' => 'Customers', 'vendor' => 'Vendors', 'staff' => 'Staff', 'admin' => 'Admins'];
?>
<section class="section">
    <div class="wrap console">
        <?php $panel = 'admin'; $here = 'users'; require APP_PATH . '/views/partials/panel_nav.php'; ?>
        <div class="console-main">
            <div class="console-head">
                <div><h1>Users</h1><p class="sub"><?= array_sum($counts) ?> people on Econsave</p></div>
                <button type="button" class="btn" data-open-dialog="add-user-dialog">Add staff or admin</button>
            </div>

            <form method="get" action="<?= BASE_URL ?>/admin/users" class="search-bar" role="search" data-live="#user-results">
                <label class="sr" for="user-q">Search users</label>
                <input type="search" id="user-q" name="q" value="<?= e($q) ?>" placeholder="Search username, name, contact email or store" autocomplete="off">
                <input type="hidden" name="role" value="<?= e($roleFilter) ?>">
                <button class="btn" type="submit">Search</button>
            </form>

            <div id="user-results">
                <div class="chips" aria-label="Filter by role">
                    <?php foreach ($filters as $key => $label): ?>
                        <a class="chip <?= $roleFilter === $key ? 'on' : '' ?>" data-live-link="#user-results"
                           href="<?= BASE_URL ?>/admin/users<?= ($qs = http_build_query(array_filter(['q' => $q, 'role' => $key], 'strlen'))) !== '' ? '?' . e($qs) : '' ?>">
                            <?= e($label) ?> <span class="chip-count"><?= $key === '' ? array_sum($counts) : (int)$counts[$key] ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>

                <?php if (!$users): ?>
                    <div class="box empty-box"><p>No one matches that search.</p></div>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="table users-table">
                            <thead><tr><th>User</th><th>Role</th><th>Status</th><th>Joined</th><th><span class="sr">Actions</span></th></tr></thead>
                            <tbody>
                            <?php foreach ($users as $u): $isMe = ((int)$u['id'] === (int)$_SESSION['user']['id']); ?>
                                <tr>
                                    <td>
                                        <div class="user-cell">
                                            <span class="avatar small" aria-hidden="true"><?= profile_visual($u) ?></span>
                                            <div><strong><a href="<?= BASE_URL ?>/admin/user/<?= (int)$u['id'] ?>"><?= e($u['full_name']) ?></a></strong><small><?= e($u['username']) ?></small></div>
                                        </div>
                                    </td>
                                    <td><span class="pill pill-role"><?= e(role_label($u['role'])) ?></span></td>
                                    <td>
                                        <span class="pill pill-<?= e(account_status_class($u['status'])) ?>"><?= e(account_status_label($u['status'])) ?></span>
                                        <?php if ($u['status'] === 'suspended' && !empty($u['suspend_reason'])): ?><small class="reason">“<?= e($u['suspend_reason']) ?>”</small><?php endif; ?>
                                    </td>
                                    <td><?= e(fmt_date($u['created_at'])) ?></td>
                                    <td>
                                        <div class="actions">
                                        <a class="btn-outline" href="<?= BASE_URL ?>/admin/user/<?= (int)$u['id'] ?>">Details<span class="sr"> for <?= e($u['full_name']) ?></span></a>
                                        <?php if ($isMe): ?>
                                            <span class="you-tag">You</span>
                                        <?php else: ?>
                                            <?php if ($u['role'] === 'vendor'): ?>
                                                <a class="btn-outline" href="<?= BASE_URL ?>/admin/vendors">Vendors page</a>
                                            <?php elseif (in_array($u['role'], ['staff', 'admin'], true)): ?>
                                                <button type="button" class="btn-outline" data-role-open data-id="<?= (int)$u['id'] ?>"
                                                        data-name="<?= e($u['full_name']) ?>" data-role="<?= e($u['role']) ?>">Change role</button>
                                            <?php endif; ?>
                                            <?php if ($u['status'] === 'suspended'): ?>
                                                <form method="post" action="<?= BASE_URL ?>/admin/user_status" class="inline">
                                                    <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                                    <input type="hidden" name="status" value="active">
                                                    <button type="submit" class="btn-outline">Reactivate</button>
                                                </form>
                                            <?php else: ?>
                                                <button type="button" class="btn-outline danger" data-reason-open
                                                        data-url="<?= BASE_URL ?>/admin/user_status" data-id="<?= (int)$u['id'] ?>"
                                                        data-field="status" data-value="suspended"
                                                        data-title="Suspend <?= e($u['full_name']) ?>"
                                                        data-sub="They are logged out straight away and will see your reason when they try to log in."
                                                        data-confirm="Suspend account">Suspend</button>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Pop-up: add a staff or admin account -->
            <dialog id="add-user-dialog" aria-labelledby="add-user-title" <?= $errors ? 'data-open' : '' ?>>
                <form method="post" action="<?= BASE_URL ?>/admin/users" class="dialog-form" novalidate>
                    <input type="hidden" name="csrf" value="<?= $csrf ?>">
                    <h2 id="add-user-title">Add a staff or admin account</h2>
                    <p class="sub">A temporary password is generated automatically. It expires in 24 hours and must be changed before the account can be used.</p>
                    <?php if (isset($errors['form'])): ?><div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
                    <div class="form-grid">
                        <div class="field full"><label for="nu_username">Username</label>
                            <input type="text" id="nu_username" name="username" maxlength="32" value="<?= e($old['username']) ?>" <?= err_attr($errors, 'username') ?>>
                            <p class="field-error"><?= err_text($errors, 'username') ?></p></div>
                        <div class="field"><label for="nu_name">Full name</label>
                            <input type="text" id="nu_name" name="full_name" value="<?= e($old['full_name']) ?>" <?= err_attr($errors, 'full_name') ?>>
                            <p class="field-error"><?= err_text($errors, 'full_name') ?></p></div>
                        <div class="field"><label for="nu_email">Contact email (optional, not a login)</label>
                            <input type="email" id="nu_email" name="contact_email" value="<?= e($old['contact_email']) ?>" <?= err_attr($errors, 'contact_email') ?>>
                            <p class="field-error"><?= err_text($errors, 'contact_email') ?></p></div>
                        <div class="field"><label for="nu_phone">Mobile number</label>
                            <input type="tel" id="nu_phone" name="phone" value="<?= e($old['phone']) ?>" <?= err_attr($errors, 'phone') ?>>
                            <p class="field-error"><?= err_text($errors, 'phone') ?></p></div>
                        <div class="field"><label for="nu_role">Role</label>
                            <select id="nu_role" name="role">
                                <option value="staff" <?= $old['role'] === 'staff' ? 'selected' : '' ?>>Staff</option>
                                <option value="admin" <?= $old['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                            </select><p class="field-error"></p></div>
                        <div class="field full"><label for="nu_delivery">Credential handoff</label>
                            <select id="nu_delivery" name="delivery_method"><option value="handoff" <?= $old['delivery_method'] === 'handoff' ? 'selected' : '' ?>>Administrator handoff</option><option value="email" <?= $old['delivery_method'] === 'email' ? 'selected' : '' ?>>Verified contact email</option></select>
                            <p class="field-error"><?= err_text($errors, 'delivery_method') ?></p></div>
                        <p class="full"><label><input type="checkbox" name="contact_verified" value="1" <?= $old['contact_verified'] ? 'checked' : '' ?>> I confirmed the email recipient through an established contact.</label></p>
                        <div class="field full"><label for="nu_pass">Your administrator password</label>
                            <input type="password" id="nu_pass" name="admin_password" autocomplete="current-password" required></div>
                    </div>
                    <div class="row">
                        <button class="btn" type="submit">Create account</button>
                        <button class="btn btn-ghost" type="button" data-close>Cancel</button>
                    </div>
                </form>
            </dialog>

            <!-- Pop-up: change someone's role -->
            <dialog id="role-dialog" aria-labelledby="role-title">
                <form method="post" action="<?= BASE_URL ?>/admin/user_role" class="dialog-form">
                    <input type="hidden" name="csrf" value="<?= $csrf ?>">
                    <input type="hidden" name="id" value="">
                    <h2 id="role-title">Change role for <span data-role-name></span></h2>
                    <p class="sub">Staff pack orders, manage stock and review products. Admins can manage everything.</p>
                    <div class="field">
                        <label for="role-select">Role</label>
                        <select id="role-select" name="role">
                            <option value="staff">Staff</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="field"><label for="role-admin-password">Your administrator password</label><input id="role-admin-password" name="admin_password" type="password" autocomplete="current-password" required></div>
                    <div class="row">
                        <button class="btn" type="submit">Save role</button>
                        <button class="btn btn-ghost" type="button" data-close>Cancel</button>
                    </div>
                </form>
            </dialog>

            <?php require APP_PATH . '/views/partials/reason_dialog.php'; ?>
        </div>
    </div>
</section>
