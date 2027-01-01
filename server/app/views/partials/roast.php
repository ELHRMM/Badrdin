<?php
/** «حمص بنك بإيدك»: لعبة تحميص نتيجتها منتج حقيقي من منتجات الفرع. من غير WebGL بتبقى اختيار عادي. */
$roastCard = static function (?array $rp): ?array {
    if ($rp === null || ($rp['unit'] ?? 'kg') !== 'kg') { return null; }
    $w = [];
    foreach (weight_options_l($rp) as $g => $label) {
        $w[] = ['g' => (int) $g, 't' => money_short_l(price_for($rp, (int) $g)), 'ok' => (int) $g <= (int) $rp['grams']];
    }
    return ['id' => (int) $rp['id'], 'name' => tr_name($rp), 'rate' => money_short_l((int) $rp['price']) . ' ' . unit_suffix_l($rp),
        'was' => !empty($rp['price_before']) ? money_short_l((int) $rp['price_before']) : '', 'w' => $w];
};
$roastBeans = [];
$rFirst = null;
foreach (roast_beans() as [$ar, $en, $slugs]) {
    $lv = [];
    foreach ($slugs as $slug) {
        $base = $slug !== null ? product_by_slug($slug, $branch) : null;
        $base = $base !== null ? pair_rows([$base], $branch)[0] : null;
        $card = $roastCard($base);
        $lv[] = $card === null ? null : [$card, $roastCard($base['spiced'] ?? null)];
        $rFirst ??= $card;
    }
    if (array_filter($lv) !== []) { $roastBeans[] = ['n' => is_en() ? $en : $ar, 'lv' => $lv]; }
}
if ($roastBeans === []) { require __DIR__ . '/latte.php'; return; }
$rT = is_en() ? [
    'k' => ['Light', 'Medium', 'Dark'], 'notes' => ['Bright and floral.', 'Balanced, the crowd favourite.', 'Bold, pleasantly bitter.'],
    'st' => ['Green beans', 'Turning yellow, smells good', 'Browning', 'Cracking!', 'Burnt!'],
    'hold' => 'Hold to light the fire', 'hint' => 'Let go at the roast you like', 'on' => 'Let go when it looks right', 'onS' => 'Careful, it burns fast', 'raw' => 'Still raw, keep going',
    'burn' => 'You burnt it! Fresh beans', 'burnS' => 'Let go a little earlier next time', 'burnL' => 'That is why we roast it for you.', 'lead' => 'Light the fire, let go when you love the colour.', 'nice' => 'Nicely done.', 'pick' => 'This one is roasted', 'more' => 'Not there yet, a little more', 'past' => 'Past its roast! Fresh beans', 'aim' => 'Let go inside the white box', 'ground' => 'Freshly ground, right now.', 'out' => 'Sold out in this shop', 'snd' => ['Sound on', 'Sound off'],
] : [
    'k' => ['فاتح', 'وسط', 'غامق'], 'notes' => ['حموضة واضحة وريحة ورد.', 'متوازن، اللي أغلب الناس بتحبه.', 'تقيل ومرارته حلوة.'],
    'st' => ['بن أخضر', 'بيصفر وريحته بتطلع', 'بيحمر', 'بيطقطق!', 'اتحرق!'],
    'hold' => 'دوس مطول وولع النار', 'hint' => 'سيب إيدك عند الدرجة اللي بتحبها', 'on' => 'سيب لما يعجبك', 'onS' => 'أوعى تسرح، البن بيتحرق بسرعة', 'raw' => 'لسه ني، كمل',
    'burn' => 'اتحرق منك! هات بن جديد', 'burnS' => 'سيبه أبدري شوية المرة الجاية', 'burnL' => 'عشان كده بنحمصهولك إحنا.', 'lead' => 'ولع النار، وسيب لما اللون يعجبك.', 'nice' => 'تسلم إيدك.', 'pick' => 'ده بيتحمص', 'more' => 'لسه، كمل شوية', 'past' => 'عديت درجته! هات بن جديد', 'aim' => 'سيب إيدك جوه المربع الأبيض', 'ground' => 'مطحون طازة، دلوقتي حالا.', 'out' => 'خلص من الفرع ده', 'snd' => ['شغل الصوت', 'اقفل الصوت'],
];
?>
<section class="roast" id="roast" aria-labelledby="roast-h" data-src="<?= e(url('assets/js/roast.js')) ?>"
         data-kinds="<?= e((string) json_encode($roastBeans, JSON_UNESCAPED_UNICODE)) ?>" data-t="<?= e((string) json_encode($rT, JSON_UNESCAPED_UNICODE)) ?>">
  <h2 id="roast-h"><?= e(t('حمص بنك بإيدك')) ?></h2>
  <p class="roast-lead" data-r="lead" aria-live="polite"><?= e($rT['lead']) ?></p>
  <div class="roast-stage" data-r="stage"><canvas data-r="c" aria-hidden="true"></canvas></div>
  <div class="roast-read"><output data-r="deg">25°</output><b data-r="say"><?= e($rT['st'][0]) ?></b></div>
  <div class="roast-panel">
    <div data-r="play">
      <div class="roast-pick" data-r="pick" role="group" aria-label="<?= e(t('اختار البن')) ?>"><?php foreach ($roastBeans as $bi => $b): ?><button type="button" aria-pressed="<?= $bi === 0 ? 'true' : 'false' ?>"><?= e($b['n']) ?></button><?php endforeach; ?></div>
      <div class="roast-bar" data-r="bar"><u data-r="zone" hidden></u><i></i></div>
      <div class="roast-marks" data-r="marks" aria-hidden="true"><span><?= e($rT['k'][0]) ?></span><span><?= e($rT['k'][1]) ?></span><span><?= e($rT['k'][2]) ?></span></div>
      <button type="button" class="roast-fire" data-r="fire"><span data-r="fireT"><?= e($rT['hold']) ?></span><small data-r="fireS"><?= e($rT['hint']) ?></small></button>
      <button type="button" class="roast-skip" data-r="skip"><?= e(t('اختار من غير ما تحمص')) ?></button>
    </div>
    <form class="roast-got" data-r="got" method="post" action="<?= e(r('cart.add')) ?>" hidden>
      <?= csrf_field() ?>
      <input type="hidden" name="product_id" value="<?= (int) $rFirst['id'] ?>"><input type="hidden" name="qty" value="250"><input type="hidden" name="back" value="<?= e(r_raw('home')) ?>">
      <div class="roast-seg" data-r="ks" role="group" aria-label="<?= e(t('درجة التحميص')) ?>" hidden><?php foreach ($rT['k'] as $k): ?><button type="button"><?= e($k) ?></button><?php endforeach; ?></div>
      <div class="roast-top"><h3 data-r="name"><?= e($rFirst['name']) ?></h3><span><span data-r="rate"><?= e($rFirst['rate']) ?></span> <s class="was" data-r="was" hidden></s></span></div>
      <div class="roast-seg" data-r="sp" role="group" aria-label="<?= e(t('سادة ولا محوج')) ?>"><button type="button"><?= e(t('سادة')) ?></button><button type="button"><?= e(t('محوج')) ?></button></div>
      <div class="roast-seg" data-r="w" role="group" aria-label="<?= e(t('اختار الوزن')) ?>"><?php foreach (weight_options_l(['unit' => 'kg']) as $label): ?><button type="button"><?= e($label) ?></button><?php endforeach; ?></div>
      <button class="btn btn-main btn-block btn-price" data-r="add"><span data-label data-added="<?= e(t('اتضاف')) ?>" data-r="addT"><?= e(t('إضافة للسلة')) ?></span><b data-r="total"><?= e($rFirst['w'][1]['t']) ?></b></button>
      <div class="roast-two"><button type="button" data-r="again"><?= e(t('حمص تاني')) ?></button></div>
    </form>
  </div>
  <button type="button" class="roast-snd" data-r="snd" aria-pressed="false"><?= e($rT['snd'][0]) ?></button>
</section>
