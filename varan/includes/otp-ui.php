<?php
/**
 * includes/otp-ui.php — shared UI pieces for the OTP verification screens.
 */

/**
 * Render a 6-box OTP entry block.
 * $inputName  – name of the hidden field that receives the code
 * $resendName – name of the resend submit button (null = no button)
 */
function renderOtpBlock($inputName, $icon, $title, $subtitle, $verified = false, $resendName = null, $cooldown = 0) {
    ?>
    <div class="otp-block<?= $verified ? ' verified' : '' ?>">
      <div class="otp-head">
        <div class="otp-ico"><i class="<?= $verified ? 'fa-solid fa-check' : sanitize($icon) ?>"></i></div>
        <div><strong><?= sanitize($title) ?></strong><span><?= $subtitle ?></span></div>
      </div>
      <?php if ($verified): ?>
        <p class="otp-verified-msg"><i class="fa-solid fa-circle-check"></i> <?= te('Verified successfully') ?></p>
      <?php else: ?>
        <div data-otp>
          <input type="hidden" name="<?= sanitize($inputName) ?>" value="">
          <div class="otp-inputs">
            <?php for ($i = 0; $i < 6; $i++): ?>
              <input type="text" class="otp-digit" inputmode="numeric" maxlength="1" autocomplete="<?= $i === 0 ? 'one-time-code' : 'off' ?>" aria-label="<?= te('Digit {n}', ['n' => $i + 1]) ?>">
            <?php endfor; ?>
          </div>
        </div>
        <?php if ($resendName): ?>
          <div class="otp-actions">
            <button type="submit" name="<?= sanitize($resendName) ?>" value="1" class="btn btn-ghost btn-sm" data-cooldown="<?= (int)$cooldown ?>" formnovalidate><i class="fa-solid fa-rotate"></i> <?= te('Resend Code') ?></button>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
    <?php
}

/** Three-step progress indicator used on register / verify / post-ad. */
function renderStepper($active) {
    $steps = [
        1 => ['fa-solid fa-user-plus', t('Your details')],
        2 => ['fa-solid fa-shield-halved', t('Verify')],
        3 => ['fa-solid fa-bullhorn', t('Post ad')],
    ];
    echo '<div class="stepper" aria-label="Progress">';
    foreach ($steps as $n => $s) {
        $cls = $n < $active ? 'done' : ($n === $active ? 'active' : '');
        $ico = $n < $active ? 'fa-solid fa-check' : $s[0];
        echo '<div class="stepper-item ' . $cls . '"><div class="stepper-dot"><i class="' . $ico . '"></i></div>' . htmlspecialchars($s[1], ENT_QUOTES, 'UTF-8') . '</div>';
    }
    echo '</div>';
}
