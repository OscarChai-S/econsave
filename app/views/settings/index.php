<section class="page-head">
    <div class="wrap">
        <h1>Settings</h1>
        <p class="lead">Make Econsave comfortable for you.</p>
    </div>
</section>

<section class="section">
    <div class="wrap settings">
        <div class="box">
            <h2>Colour vision</h2>
            <p class="sub">Pick a palette that is easier for you to tell apart. It changes the whole site on this device.</p>
            <fieldset class="cb-grid">
                <legend class="sr">Colour vision mode</legend>
                <?php foreach ($modes as $m): ?>
                    <label class="cb-card">
                        <input type="radio" name="cb_mode" value="<?= e($m[0]) ?>" <?= $m[0] === 'default' ? 'checked' : '' ?>>
                        <span class="swatches" aria-hidden="true">
                            <?php foreach ($m[3] as $c): ?><i style="background: <?= e($c) ?>"></i><?php endforeach; ?>
                        </span>
                        <span class="cb-title"><?= e($m[1]) ?></span>
                        <small><?= e($m[2]) ?></small>
                    </label>
                <?php endforeach; ?>
            </fieldset>
            <p class="hint" id="cb-saved" role="status"></p>
        </div>

        <div class="box">
            <h2>Account</h2>
            <p><?= !empty($_SESSION['user']) ? 'Change your name, phone number or password on your account page.' : 'Your display preferences work without an account. Log in to manage your profile and orders.' ?></p>
            <a class="btn" href="<?= BASE_URL ?>/account"><?= !empty($_SESSION['user']) ? 'Open my account' : 'Log in to my account' ?></a>
        </div>
    </div>
</section>
