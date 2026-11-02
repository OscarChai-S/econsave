<?php /* A pop-up that asks for a reason. Buttons with data-reason-open fill it in and open it. Needs $csrf. */ ?>
<dialog id="reason-dialog" aria-labelledby="reason-title">
    <form method="post" action="" class="dialog-form">
        <input type="hidden" name="csrf" value="<?= $csrf ?>">
        <input type="hidden" name="id" value="">
        <input type="hidden" name="" value="" data-extra>
        <h2 id="reason-title" data-reason-title>Reason</h2>
        <p class="sub" data-reason-sub></p>
        <div class="field">
            <label for="reason-text">Reason</label>
            <textarea id="reason-text" name="reason" rows="3" minlength="5" maxlength="200" required></textarea>
        </div>
        <div class="row">
            <button class="btn" type="submit" data-reason-confirm>Confirm</button>
            <button class="btn btn-ghost" type="button" data-close>Cancel</button>
        </div>
    </form>
</dialog>
