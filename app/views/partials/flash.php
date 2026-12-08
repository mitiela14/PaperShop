<?php
$successMsg = $success ?? null;
$errorMsg = $error ?? ($errors['global'] ?? null);
?>
<?php if (!empty($successMsg)): ?>
  <p class="message" role="status"><?= htmlspecialchars((string) $successMsg, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>
<?php if (!empty($errorMsg)): ?>
  <p class="error" role="alert"><?= htmlspecialchars((string) $errorMsg, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>
