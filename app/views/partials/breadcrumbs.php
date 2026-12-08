<?php
/** @var array<int, array{label:string, href?:string}> $breadcrumbs */
$breadcrumbs = $breadcrumbs ?? [];
if ($breadcrumbs === []) {
    return;
}
?>
<style>
  .ps-breadcrumbs { max-width:1150px; margin:-8px auto 16px; padding:0 20px; font-size:13px; color:#6f6578; }
  .ps-breadcrumbs ol { list-style:none; padding:0; margin:0; display:flex; flex-wrap:wrap; gap:6px; align-items:center; }
  .ps-breadcrumbs a { color:#7C57A7; text-decoration:none; }
  .ps-breadcrumbs a:hover { text-decoration:underline; }
  .ps-breadcrumbs .sep { color:#a79bb1; }
</style>
<nav class="ps-breadcrumbs" aria-label="Fil d'Ariane">
  <ol>
    <?php foreach ($breadcrumbs as $index => $crumb): ?>
      <?php if ($index > 0): ?><li class="sep" aria-hidden="true">/</li><?php endif; ?>
      <li>
        <?php if (!empty($crumb['href']) && $index < count($breadcrumbs) - 1): ?>
          <a href="<?= htmlspecialchars($crumb['href'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($crumb['label'], ENT_QUOTES, 'UTF-8') ?></a>
        <?php else: ?>
          <span aria-current="page"><?= htmlspecialchars($crumb['label'], ENT_QUOTES, 'UTF-8') ?></span>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ol>
</nav>
