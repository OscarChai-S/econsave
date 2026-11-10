<?php $isReg = ($tab === 'register'); ?>
<section class="auth">
    <div class="wrap">
        <div class="card">
            <div class="tabs" id="auth-tabs" data-active="<?= $isReg ? 'register' : 'login' ?>">
                <a href="<?= BASE_URL ?>/auth/login" data-tab="login" data-title="Log in"
                   <?= !$isReg ? 'aria-current="page"' : '' ?>>Log in</a>
                <a href="<?= BASE_URL ?>/auth/register" data-tab="register" data-title="Create account"
                   <?= $isReg ? 'aria-current="page"' : '' ?>>Create account</a>
            </div>

            <div class="panels">

                <!-- LOG IN -->
                <div class="panel <?= !$isReg ? 'is-active' : '' ?>" id="panel-login">
                    <h1>Log in</h1>
                    <p class="sub"><?= auth_destination() === '/order/checkout' ? 'Log in to continue checkout. Your basket is saved.' : 'Welcome back. Log in to checkout, manage your account and see your orders.' ?></p>

                    <?php if (!empty($flash) && $flash !== 'Log in to continue.'): ?>
                        <div class="alert alert-ok" role="status"><?= e($flash) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($loginErrors['form'])): ?>
                        <div class="alert alert-error" role="alert"><?= e($loginErrors['form']) ?></div>
                    <?php endif; ?>

                    <form method="post" action="<?= BASE_URL ?>/auth/login" novalidate data-mode="login">
                        <input type="hidden" name="csrf" value="<?= $csrf ?>">

                        <div class="field">
                            <label for="login_identifier">Username or customer email</label>
                            <input type="text" id="login_identifier" name="identifier" autocomplete="username" maxlength="120" autocapitalize="none" spellcheck="false" aria-describedby="login-identifier-hint login_identifier-error"
                                   value="<?= e($loginOld['identifier']) ?>" <?= err_attr($loginErrors, 'identifier') ?>>
                            <p class="field-error" data-for="identifier" id="login_identifier-error"><?= e($loginErrors['identifier'] ?? '') ?></p>
                            <p class="hint" id="login-identifier-hint">Customers can use their username or email. Vendors, staff and administrators must use their username.</p>
                        </div>

                        <div class="field">
                            <label for="login_password">Password</label>
                            <input type="password" id="login_password" name="password" autocomplete="current-password" aria-describedby="login_password-error"
                                   <?= isset($loginErrors['password']) ? 'aria-invalid="true"' : '' ?>>
                            <p class="field-error" data-for="password" id="login_password-error"><?= e($loginErrors['password'] ?? '') ?></p>
                        </div>

                        <button class="btn" type="submit">Log in</button>
                        <p><a href="<?= BASE_URL ?>/auth/forgot">Forgot your password?</a> · <a href="<?= BASE_URL ?>/support">Get help</a></p>
                        <p>Want to sell on Econsave? <a href="<?= BASE_URL ?>/vendor/apply">Become a vendor</a>.</p>
                    </form>
                </div>

                <!-- CREATE ACCOUNT -->
                <div class="panel <?= $isReg ? 'is-active' : '' ?>" id="panel-register">
                    <h1>Create customer account</h1>
                    <p class="sub">Shop groceries and save your orders. Want to sell? <a href="<?= BASE_URL ?>/vendor/apply">Apply to become a vendor</a> without creating a customer account.</p>

                    <?php if (!empty($regErrors['form'])): ?>
                        <div class="alert alert-error" role="alert"><?= e($regErrors['form']) ?></div>
                    <?php endif; ?>

                    <form method="post" action="<?= BASE_URL ?>/auth/register" novalidate data-mode="register">
                        <input type="hidden" name="csrf" value="<?= $csrf ?>">

                        <div class="form-grid">
                            <div class="field full">
                                <label for="reg_username">Username</label>
                                <input type="text" id="reg_username" name="username" autocomplete="username" maxlength="32" autocapitalize="none" spellcheck="false" aria-describedby="reg-username-hint reg_username-error"
                                       value="<?= e($regOld['username']) ?>" <?= err_attr($regErrors, 'username') ?>>
                                <p class="field-error" data-for="username" id="reg_username-error"><?= err_text($regErrors, 'username') ?></p>
                                <p class="hint" id="reg-username-hint">3–32 characters. Start with a letter; use letters, numbers, dots, underscores or hyphens. Usernames ignore case.</p>
                            </div>
                            <div class="field full">
                                <label for="reg_full_name">Full name</label>
                                <input type="text" id="reg_full_name" name="full_name" autocomplete="name"
                                       value="<?= e($regOld['full_name']) ?>"
                                       <?= isset($regErrors['full_name']) ? 'aria-invalid="true"' : '' ?>>
                                <p class="field-error" data-for="full_name"><?= e($regErrors['full_name'] ?? '') ?></p>
                            </div>

                            <div class="field">
                                <label for="reg_email">Email</label>
                                <input type="email" id="reg_email" name="email" autocomplete="email" maxlength="120" placeholder="name@example.com" aria-describedby="reg-email-hint reg_email-error"
                                       value="<?= e($regOld['email']) ?>"
                                       <?= isset($regErrors['email']) ? 'aria-invalid="true"' : '' ?>>
                                <p class="field-error" data-for="email" id="reg_email-error"><?= e($regErrors['email'] ?? '') ?></p>
                                <p class="hint" id="reg-email-hint">Include @ and a full domain, for example name@example.com.</p>
                            </div>

                            <div class="field">
                                <label for="reg_phone">Mobile number</label>
                                <input type="tel" id="reg_phone" name="phone" autocomplete="tel" placeholder="012-345 6789"
                                       value="<?= e($regOld['phone']) ?>"
                                       <?= isset($regErrors['phone']) ? 'aria-invalid="true"' : '' ?>>
                                <p class="field-error" data-for="phone"><?= e($regErrors['phone'] ?? '') ?></p>
                            </div>

                            <div class="field">
                                <label for="reg_password">Password</label>
                                <input type="password" id="reg_password" name="password" autocomplete="new-password" maxlength="72"
                                       <?= isset($regErrors['password']) ? 'aria-invalid="true"' : '' ?>>
                                <p class="field-error" data-for="password"><?= e($regErrors['password'] ?? '') ?></p>
                            </div>

                            <div class="field">
                                <label for="reg_confirm_password">Confirm password</label>
                                <input type="password" id="reg_confirm_password" name="confirm_password" autocomplete="new-password" maxlength="72"
                                       <?= isset($regErrors['confirm_password']) ? 'aria-invalid="true"' : '' ?>>
                                <p class="field-error" data-for="confirm_password"><?= e($regErrors['confirm_password'] ?? '') ?></p>
                            </div>

                            <p class="hint full">Password: 8 to 72 characters, with upper-case, lower-case and a number.</p>
                        </div>

                        <button class="btn" type="submit">Create account</button>
                    </form>
                </div>

            </div>
        </div>
    </div>
</section>
