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
                            <label for="login_email">Email</label>
                            <input type="email" id="login_email" name="email" autocomplete="email" aria-describedby="login_email-error"
                                   value="<?= e($loginOld['email']) ?>"
                                   <?= isset($loginErrors['email']) ? 'aria-invalid="true"' : '' ?>>
                            <p class="field-error" data-for="email" id="login_email-error"><?= e($loginErrors['email'] ?? '') ?></p>
                        </div>

                        <div class="field">
                            <label for="login_password">Password</label>
                            <input type="password" id="login_password" name="password" autocomplete="current-password" aria-describedby="login_password-error"
                                   <?= isset($loginErrors['password']) ? 'aria-invalid="true"' : '' ?>>
                            <p class="field-error" data-for="password" id="login_password-error"><?= e($loginErrors['password'] ?? '') ?></p>
                        </div>

                        <button class="btn" type="submit">Log in</button>
                        <p><a href="<?= BASE_URL ?>/auth/forgot">Forgot your password?</a> · <a href="<?= BASE_URL ?>/support">Get help</a></p>
                    </form>
                </div>

                <!-- CREATE ACCOUNT -->
                <div class="panel <?= $isReg ? 'is-active' : '' ?>" id="panel-register">
                    <h1>Create account</h1>
                    <p class="sub">Shop groceries, or sell your own products on Econsave.</p>

                    <?php if (!empty($regErrors['form'])): ?>
                        <div class="alert alert-error" role="alert"><?= e($regErrors['form']) ?></div>
                    <?php endif; ?>

                    <form method="post" action="<?= BASE_URL ?>/auth/register" novalidate data-mode="register">
                        <input type="hidden" name="csrf" value="<?= $csrf ?>">

                        <fieldset class="type-picker">
                            <legend class="sr">Account type</legend>
                            <label class="type-card">
                                <input type="radio" name="account_type" value="customer" id="type_customer"
                                       <?= $regOld['account_type'] !== 'vendor' ? 'checked' : '' ?>>
                                <span class="type-title">Customer</span>
                                <span class="type-sub">Shop groceries</span>
                            </label>
                            <label class="type-card">
                                <input type="radio" name="account_type" value="vendor" id="type_vendor"
                                       <?= $regOld['account_type'] === 'vendor' ? 'checked' : '' ?>>
                                <span class="type-title">Vendor</span>
                                <span class="type-sub">Sell on Econsave</span>
                            </label>
                        </fieldset>

                        <!-- Opens when "Vendor" is selected -->
                        <div class="vendor-fields">
                            <div class="vendor-inner">
                                <div class="form-grid">
                                    <div class="field">
                                        <label for="reg_store_name">Store name</label>
                                        <input type="text" id="reg_store_name" name="store_name" autocomplete="organization"
                                               value="<?= e($regOld['store_name']) ?>"
                                               <?= isset($regErrors['store_name']) ? 'aria-invalid="true"' : '' ?>>
                                        <p class="field-error" data-for="store_name"><?= e($regErrors['store_name'] ?? '') ?></p>
                                    </div>
                                    <div class="field">
                                        <label for="reg_business_reg_no">SSM registration no.</label>
                                        <input type="text" id="reg_business_reg_no" name="business_reg_no" inputmode="numeric"
                                               placeholder="12 digits" value="<?= e($regOld['business_reg_no']) ?>"
                                               <?= isset($regErrors['business_reg_no']) ? 'aria-invalid="true"' : '' ?>>
                                        <p class="field-error" data-for="business_reg_no"><?= e($regErrors['business_reg_no'] ?? '') ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-grid">
                            <div class="field full">
                                <label for="reg_full_name">Full name</label>
                                <input type="text" id="reg_full_name" name="full_name" autocomplete="name"
                                       value="<?= e($regOld['full_name']) ?>"
                                       <?= isset($regErrors['full_name']) ? 'aria-invalid="true"' : '' ?>>
                                <p class="field-error" data-for="full_name"><?= e($regErrors['full_name'] ?? '') ?></p>
                            </div>

                            <div class="field">
                                <label for="reg_email">Email</label>
                                <input type="email" id="reg_email" name="email" autocomplete="email"
                                       value="<?= e($regOld['email']) ?>"
                                       <?= isset($regErrors['email']) ? 'aria-invalid="true"' : '' ?>>
                                <p class="field-error" data-for="email"><?= e($regErrors['email'] ?? '') ?></p>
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
