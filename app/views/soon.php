<?php
/**
 * صفحة «قربنا نفتح» — بتتعرض للزوار وقت ما وضع الافتتاح شغّال.
 * @var int $left   الثواني الفاضلة لحد الافتتاح (محسوبة في السيرفر)
 * @var int $span   مدة العدّ كلها بالثواني (علشان شريط التحميص)
 * @var bool $auto  الموقع بيفتح لوحده أول ما المعاد يجي
 */
?>
<div class="glow"></div>
<canvas id="seeds" aria-hidden="true"></canvas>

<main class="soon-wrap" data-left="<?= (int) $left ?>" data-span="<?= (int) $span ?>" id="soon">
  <div class="mark" aria-hidden="true">🧡</div>

  <h1 id="head" dir="ltr">Coming Soon</h1>
  <p class="lede" id="lede">لسه بيتحمص 😉</p>

  <?php if ($left > 0): ?>
  <div class="count" role="timer" aria-label="الوقت الفاضل على الافتتاح">
    <div class="cell"><b id="d">00</b><i>يوم</i></div>
    <div class="cell"><b id="h">00</b><i>ساعة</i></div>
    <div class="cell"><b id="m">00</b><i>دقيقة</i></div>
    <div class="cell sec"><b id="s">00</b><i>ثانية</i></div>
  </div>

  <section class="roast" aria-label="درجة التحميص">
    <div class="roast-head">
      <span>درجة التحميص</span>
      <span id="stage">لسه فاتح</span>
    </div>
    <div class="bar" id="bar" role="img" aria-label="تقدّم التجهيز"><i></i></div>
  </section>
  <?php endif; ?>

  <?php if ($auto): ?>
    <a class="enter" href="<?= e(r('home')) ?>">ادخل الموقع</a>
  <?php endif; ?>
</main>
