<?php
/** @var array $groups @var array $categories @var ?array $active @var string $search @var int $count */
?>
<section class="page-head">
  <div class="page-head-in">
    <h1><?= e($active !== null ? tr_name($active) : t('كل الأصناف')) ?></h1>
    <p><?= e(t('دي أسعار فرع')) ?> <?= e(tr_branch(current_branch())) ?> <?= e(t('واللي متاح فيه. بدل الفرع من فوق لو عايز التاني.')) ?></p>
  </div>
</section>

<div class="shop">
  <aside class="filters">
    <form class="search" method="get" action="<?= e(url('index.php')) ?>" role="search">
      <input type="hidden" name="r" value="shop">
      <?php if ($active !== null && $active['slug'] !== 'best'): ?>
        <input type="hidden" name="c" value="<?= e($active['slug']) ?>">
      <?php endif; ?>
      <label class="sr-only" for="q"><?= e(t('ابحث عن صنف')) ?></label>
      <input id="q" name="q" type="search" value="<?= e($search) ?>" placeholder="<?= e(t('دور على اللي نفسك فيه')) ?>" autocomplete="off">
      <button class="btn btn-main btn-small"><?= e(t('بحث')) ?></button>
    </form>

    <nav class="cat-list" aria-label="<?= e(t('الأقسام')) ?>">
      <a href="<?= e(r('shop')) ?>"<?= $active === null ? ' aria-current="page"' : '' ?>><?= e(t('كل الأصناف')) ?></a>
      <a href="<?= e(r('shop', ['c' => 'best'])) ?>"<?= ($active['slug'] ?? '') === 'best' ? ' aria-current="page"' : '' ?>><?= e(t('الأكثر طلبًا')) ?></a>
      <?php foreach ($categories as $c): ?>
        <a href="<?= e(r('shop', ['c' => $c['slug']])) ?>" data-cat="<?= e($c['slug']) ?>"<?= ($active['slug'] ?? '') === $c['slug'] ? ' aria-current="page"' : '' ?>><?= e(tr_name($c)) ?></a>
      <?php endforeach; ?>
    </nav>
  </aside>

  <div class="results">
    <?php if ($count === 0): ?>
      <div class="empty">
        <h2><?= e(t('ملقيناش حاجة')) ?></h2>
        <p><?= e(t('جرب كلمة تانية، أو اتفرج على كل الأصناف.')) ?></p>
        <a class="btn btn-main" href="<?= e(r('shop')) ?>"><?= e(t('كل الأصناف')) ?></a>
      </div>
    <?php else: ?>
      <?php foreach ($groups as $groupName => $items): ?>
        <section class="group"<?= $active === null && $search === '' ? ' data-cat="' . e((string) $items[0]['category_slug']) . '"' : '' ?>>
          <?php /* في صفحة قسم واحد العنوان فوق كفاية */ ?>
          <h2 class="group-title<?= $active !== null ? ' sr-only' : '' ?>"><?= e($active !== null ? tr_name($active) : $groupName) ?></h2>
          <div class="cat-grid">
            <?php foreach ($items as $p): ?>
              <?php require __DIR__ . '/partials/product_tile.php'; ?>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
