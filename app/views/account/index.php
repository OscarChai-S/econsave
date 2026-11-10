<?php
$af  = $addressForm['old'] ?? ['id' => 0, 'label' => '', 'recipient' => '', 'phone' => '', 'line' => '', 'city' => '', 'postcode' => ''];
$ae  = $addressForm['errors'] ?? [];
$openAddress = ($addressForm !== null) || ($next === 'checkout' && !$addresses);
$full = (count($addresses) >= MAX_ADDRESSES);
?>
<section class="page-head">
    <div class="wrap">
        <div class="profile">
            <span class="avatar big" aria-hidden="true"><?= profile_visual($me) ?></span>
            <div>
                <h1><?= e($me['full_name']) ?></h1>
                <p class="lead"><span class="pill pill-role"><?= e(role_label($me['role'])) ?></span> <?= e($me['username']) ?></p>
                <?php if ($me['role'] === 'customer'): ?>
                    <p><a href="<?= BASE_URL ?>/account/verification"><?= $me['email_verified_at'] ? 'Manage verified email' : 'Verify your email for checkout' ?></a> · <a href="<?= BASE_URL ?>/favorites">My Favorites</a> · <a href="<?= BASE_URL ?>/vendor/apply">Apply to sell on Econsave</a></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="wrap">

        <div class="box" id="addresses">
            <div class="box-head">
                <h2>Delivery addresses</h2>
                <button type="button" class="btn" data-address-open data-id="" data-label="" data-recipient="<?= e($me['full_name']) ?>"
                        data-phone="<?= e($me['phone']) ?>" data-line="" data-city="" data-postcode="" <?= $full ? 'disabled' : '' ?>>Add an address</button>
            </div>
            <p class="sub">Save up to <?= MAX_ADDRESSES ?> addresses. The one marked “Delivery address” is where your orders go.</p>

            <?php if ($next === 'checkout' && $addresses): ?>
                <div class="banner">
                    <span>Choose your delivery address, then carry on to checkout.</span>
                    <a class="btn" href="<?= BASE_URL ?>/order/checkout">Continue to checkout</a>
                </div>
            <?php endif; ?>

            <?php if (!$addresses): ?>
                <p class="empty">You haven't saved an address yet.</p>
            <?php else: ?>
                <div class="address-grid">
                    <?php foreach ($addresses as $a): $isDefault = ((int)$a['is_default'] === 1); ?>
                        <article class="address-card <?= $isDefault ? 'is-default' : '' ?>">
                            <header>
                                <strong><?= e($a['label']) ?></strong>
                                <?php if ($isDefault): ?><span class="pill pill-approved">Delivery address</span><?php endif; ?>
                            </header>
                            <p><?= e($a['recipient']) ?> · <?= e($a['phone']) ?></p>
                            <p><?= e($a['line']) ?><br><?= e($a['postcode']) ?> <?= e($a['city']) ?></p>
                            <div class="actions">
                                <?php if (!$isDefault): ?>
                                    <form method="post" action="<?= BASE_URL ?>/account/address_default" class="inline">
                                        <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                                        <input type="hidden" name="next" value="<?= e($next) ?>">
                                        <button type="submit" class="btn-outline">Use for delivery</button>
                                    </form>
                                <?php endif; ?>
                                <button type="button" class="btn-outline" data-address-open data-id="<?= (int)$a['id'] ?>"
                                        data-label="<?= e($a['label']) ?>" data-recipient="<?= e($a['recipient']) ?>" data-phone="<?= e($a['phone']) ?>"
                                        data-line="<?= e($a['line']) ?>" data-city="<?= e($a['city']) ?>" data-postcode="<?= e($a['postcode']) ?>">Edit</button>
                                <form method="post" action="<?= BASE_URL ?>/account/address_delete" class="inline" onsubmit="return confirm('Delete this address?');">
                                    <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                                    <button type="submit" class="btn-outline danger">Delete</button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="two-col even">
            <div class="box">
                <h2>Profile</h2>
                <form method="post" action="<?= BASE_URL ?>/account" novalidate>
                    <input type="hidden" name="csrf" value="<?= $csrf ?>">
                    <input type="hidden" name="form" value="profile">
                    <div class="field">
                        <label for="ac_name">Full name</label>
                        <input type="text" id="ac_name" name="full_name" value="<?= e($old['full_name']) ?>" <?= err_attr($profileErrors, 'full_name') ?>>
                        <p class="field-error"><?= err_text($profileErrors, 'full_name') ?></p>
                    </div>
                    <div class="field">
                        <label for="ac_phone">Mobile number</label>
                        <input type="tel" id="ac_phone" name="phone" value="<?= e($old['phone']) ?>" <?= err_attr($profileErrors, 'phone') ?>>
                        <p class="field-error"><?= err_text($profileErrors, 'phone') ?></p>
                    </div>
                    <p class="hint">Username: <?= e($me['username']) ?><br><?= $me['role'] === 'customer' ? 'Customer email' : 'Contact email (not a login)' ?>: <?= e(($me['role'] === 'customer' ? $me['email'] : $me['contact_email']) ?: 'Not provided') ?></p>
                    <?php if ($me['role'] === 'vendor'): ?><p class="hint">Store: <?= e($me['store_name']) ?> · <?= e(account_status_label($me['status'])) ?></p><?php endif; ?>
                    <button class="btn" type="submit">Save profile</button>
                </form>
                <h3 id="profile-photo">Profile photo</h3>
                <form method="post" action="<?= BASE_URL ?>/account#profile-photo" enctype="multipart/form-data">
                    <input type="hidden" name="csrf" value="<?= $csrf ?>">
                    <input type="hidden" name="form" value="photo">
                    <div class="field">
                        <label for="ac_photo">Choose a photo</label>
                        <input type="file" id="ac_photo" name="profile_photo" accept="image/jpeg,image/png,image/webp" aria-describedby="ac_photo_hint ac_photo_error" <?= err_attr($photoErrors, 'profile_photo') ?>>
                        <p class="hint" id="ac_photo_hint">JPG, PNG or WebP, up to 2 MB. Maximum 4,096 pixels per side and 16 megapixels. Visible to you and administrators.</p>
                        <p class="field-error" id="ac_photo_error" role="alert"><?= err_text($photoErrors, 'profile_photo') ?></p>
                    </div>
                    <div class="actions">
                        <button class="btn" type="submit" name="photo_action" value="upload">Upload photo</button>
                        <?php if (!empty($me['profile_photo'])): ?>
                            <button class="btn btn-ghost" type="submit" name="photo_action" value="remove">Remove photo</button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="box">
                <h2>Change password</h2>
                <form method="post" action="<?= BASE_URL ?>/account" novalidate>
                    <input type="hidden" name="csrf" value="<?= $csrf ?>">
                    <input type="hidden" name="form" value="password">
                    <?php foreach ([['current_password', 'Current password', 'current-password'], ['new_password', 'New password', 'new-password'], ['confirm_password', 'Confirm new password', 'new-password']] as $f): ?>
                        <div class="field">
                            <label for="ac_<?= $f[0] ?>"><?= $f[1] ?></label>
                            <input type="password" id="ac_<?= $f[0] ?>" name="<?= $f[0] ?>" autocomplete="<?= $f[2] ?>" <?= err_attr($passwordErrors, $f[0]) ?>>
                            <p class="field-error"><?= err_text($passwordErrors, $f[0]) ?></p>
                        </div>
                    <?php endforeach; ?>
                    <button class="btn" type="submit">Change password</button>
                </form>
            </div>
        </div>

        <?php if (can_buy($me['role'])): ?>
        <h2>Recent orders</h2>
        <?php if (!$orders): ?>
            <p class="empty">No orders yet.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Order</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th><span class="sr">Details</span></th></tr></thead>
                    <tbody>
                    <?php foreach ($orders as $o): ?>
                        <tr><td><strong><?= e($o['order_no']) ?></strong></td><td><?= e(fmt_date($o['created_at'])) ?></td>
                            <td><?= (int)$o['item_count'] ?></td><td><?= money($o['total']) ?></td>
                            <td><span class="pill pill-<?= e($o['status']) ?>"><?= e(status_label($o['status'])) ?></span></td>
                            <td><a class="link-btn" href="<?= BASE_URL ?>/order/view/<?= e($o['order_no']) ?>">View</a></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="after-table"><a class="btn btn-ghost" href="<?= BASE_URL ?>/order/history">All orders</a></p>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<!-- Pop-up: add or edit an address -->
<dialog id="address-dialog" aria-labelledby="address-title" <?= $openAddress ? 'data-open' : '' ?>>
    <form method="post" action="<?= BASE_URL ?>/account/address_save" class="dialog-form" novalidate>
        <input type="hidden" name="csrf" value="<?= $csrf ?>">
        <input type="hidden" name="id" value="<?= (int)$af['id'] ?>">
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <h2 id="address-title" data-address-title><?= (int)$af['id'] > 0 ? 'Edit address' : 'Add an address' ?></h2>
        <div class="form-grid">
            <div class="field"><label for="ad_label">Name this address</label>
                <input type="text" id="ad_label" name="label" placeholder="Home, Office…" value="<?= e($af['label']) ?>" <?= err_attr($ae, 'label') ?>>
                <p class="field-error"><?= err_text($ae, 'label') ?></p></div>
            <div class="field"><label for="ad_recipient">Receiver's name</label>
                <input type="text" id="ad_recipient" name="recipient" value="<?= e($af['recipient'] !== '' ? $af['recipient'] : ($addressForm ? '' : $me['full_name'])) ?>" <?= err_attr($ae, 'recipient') ?>>
                <p class="field-error"><?= err_text($ae, 'recipient') ?></p></div>
            <div class="field"><label for="ad_phone">Mobile number</label>
                <input type="tel" id="ad_phone" name="phone" value="<?= e($af['phone'] !== '' ? $af['phone'] : ($addressForm ? '' : $me['phone'])) ?>" <?= err_attr($ae, 'phone') ?>>
                <p class="field-error"><?= err_text($ae, 'phone') ?></p></div>
            <div class="field"><label for="ad_postcode">Postcode</label>
                <input type="text" id="ad_postcode" name="postcode" inputmode="numeric" maxlength="5" value="<?= e($af['postcode']) ?>" <?= err_attr($ae, 'postcode') ?>>
                <p class="field-error"><?= err_text($ae, 'postcode') ?></p></div>
            <div class="field full"><label for="ad_line">Street address</label>
                <input type="text" id="ad_line" name="line" placeholder="House number, street, area" value="<?= e($af['line']) ?>" <?= err_attr($ae, 'line') ?>>
                <p class="field-error"><?= err_text($ae, 'line') ?></p></div>
            <div class="field full"><label for="ad_city">City</label>
                <input type="text" id="ad_city" name="city" value="<?= e($af['city']) ?>" <?= err_attr($ae, 'city') ?>>
                <p class="field-error"><?= err_text($ae, 'city') ?></p></div>
        </div>
        <div class="row">
            <button class="btn" type="submit">Save address</button>
            <button class="btn btn-ghost" type="button" data-close>Cancel</button>
        </div>
    </form>
</dialog>
