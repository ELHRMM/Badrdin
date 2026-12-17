<?php /** @var array $order @var array $items @var array $events */ ?>
<div class="two-col">
  <section class="block">
    <div class="block-head">
      <h2>طلب <?= e($order['ref']) ?></h2>
      <span class="pill pill-<?= e($order['status']) ?>"><?= e(status_label((string) $order['status'])) ?></span>
      <?php if (!empty($order['sub_id'])): ?><span class="pill">🔁 اشتراك</span><?php endif; ?>
      <?php if (!empty($order['referrer_id'])): ?><span class="pill">🤝 بكود صاحبه</span><?php endif; ?>
      <?php if ((int) ($order['gift'] ?? 0) === 1): ?><span class="pill">🎁 هدية</span><?php endif; ?>
      <a class="btn btn-small btn-ghost print-link" href="<?= e(r('admin.invoice', ['id' => (int) $order['id']])) ?>" target="_blank" rel="noopener">🖨 فاتورة</a>
    </div>

    <table class="table">
      <thead><tr><th>الصنف</th><th>الكمية</th><th>سعر الكيلو</th><th>الإجمالي</th></tr></thead>
      <tbody>
        <?php foreach ($items as $item): ?>
          <tr>
            <td>
              <?= e($item['name']) ?>
              <?php if (!empty($item['grind'])): ?>
                <br><span class="grind-tag">⚙ <?= e((string) $item['grind']) ?></span>
              <?php endif; ?>
            </td>
            <td><?= (int) $item['grams'] ?></td>
            <td><?= e(money((int) $item['unit_price'])) ?></td>
            <td><?= e(money((int) $item['amount'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr><td colspan="3">المنتجات</td><td><?= e(money((int) $order['subtotal'])) ?></td></tr>
        <?php if ((int) $order['discount'] > 0): ?>
          <tr><td colspan="3">خصم <?= e((string) $order['coupon']) ?></td><td>− <?= e(money((int) $order['discount'])) ?></td></tr>
        <?php endif; ?>
        <tr><td colspan="3">التوصيل<?= $order['distance_km'] !== null ? ' — ' . e((string) $order['distance_km']) . ' كم' : '' ?></td><td><?= e(money((int) $order['delivery'])) ?></td></tr>
        <?php if ((int) ($order['gift_wrap'] ?? 0) > 0): ?>
          <tr><td colspan="3">تغليف هدية</td><td><?= e(money((int) $order['gift_wrap'])) ?></td></tr>
        <?php endif; ?>
        <tr class="strong"><td colspan="3">الإجمالي</td><td><?= e(money((int) $order['total'])) ?></td></tr>
      </tfoot>
    </table>

    <?php if ((int) ($order['gift'] ?? 0) === 1): ?>
      <div class="gift-card-admin">
        <h3>🎁 الطلب ده هدية</h3>
        <p><b>المستلم:</b> <?= e((string) ($order['gift_name'] ?? '')) ?> — <span dir="ltr"><?= e((string) ($order['gift_phone'] ?? '')) ?></span></p>
        <?php if (!empty($order['gift_message'])): ?>
          <p><b>رسالة الكارت:</b> «<?= e((string) $order['gift_message']) ?>»</p>
        <?php endif; ?>
        <p class="muted">⚠ متحطش أسعار ولا فاتورة جوه العلبة. حصّل المبلغ من المرسل (<?= e((string) $order['customer']) ?> — <span dir="ltr"><?= e((string) $order['phone']) ?></span>) قبل ما الطلب يخرج، علشان المستلم مايدفعش حاجة.</p>
      </div>
    <?php endif; ?>

    <form class="status-form" method="post" action="<?= e(r('admin.order.status')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int) $order['id'] ?>">
      <label for="status">غيّر الحالة</label>
      <select id="status" name="status">
        <?php foreach (order_statuses() as $key => $label): ?>
          <option value="<?= e($key) ?>"<?= $order['status'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <label class="sr-only" for="note">ملاحظة</label>
      <input id="note" name="note" maxlength="200" placeholder="ملاحظة تظهر للعميل (اختياري)">
      <button class="btn btn-main btn-small">احفظ وابعت للعميل</button>
    </form>

    <form class="status-form" method="post" action="<?= e(r('admin.order.branch')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int) $order['id'] ?>">
      <label for="branch">حوّل الطلب لفرع</label>
      <select id="branch" name="branch">
        <?php foreach (branches() as $bid => $bb): ?>
          <option value="<?= (int) $bid ?>"<?= (int) $order['branch'] === (int) $bid ? ' selected' : '' ?>><?= e($bb['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <label class="sr-only" for="bnote">سبب التحويل</label>
      <input id="bnote" name="note" maxlength="200" placeholder="السبب (اختياري) — بيتسجّل في تاريخ الطلب">
      <button class="btn btn-ghost btn-small">حوّل الطلب</button>
    </form>
    <p class="muted">التحويل بيرجّع الكميات للفرع القديم ويخصمها من الجديد، والأسعار المتفق عليها مع العميل مابتتغيرش، وبيوصله رسالة بالتحويل.</p>

    <?php if (sees_all_branches()): ?>
      <form class="danger-form" method="post" action="<?= e(r('admin.order.delete')) ?>"
            data-confirm="تمسح الطلب <?= e((string) $order['ref']) ?> نهائي؟ مفيش رجوع بعد كده.">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $order['id'] ?>">
        <div>
          <b>مسح الطلب</b>
          <span>بيتشال نهائي من اللوحة، والكميات بترجع للمخزن لو الطلب مش ملغي.</span>
        </div>
        <button class="btn btn-danger btn-small">امسح الطلب</button>
      </form>
    <?php endif; ?>
  </section>

  <aside class="block">
    <h2>بيانات العميل</h2>
    <dl class="facts">
      <div><dt>الاسم</dt><dd><?= e($order['customer']) ?></dd></div>
      <div><dt>الموبايل</dt><dd><a href="tel:<?= e($order['phone']) ?>"><?= e($order['phone']) ?></a></dd></div>
      <div><dt>الاستلام</dt><dd><?= e(fulfilment_label((string) $order['fulfilment'])) ?></dd></div>
      <div><dt>الفرع</dt><dd><?= e(branch_name((int) $order['branch'])) ?></dd></div>
      <?php if (!empty($order['address'])): ?>
        <div><dt>العنوان</dt><dd><?= e($order['address']) ?></dd></div>
      <?php endif; ?>
      <?php if ($order['lat'] !== null && $order['lng'] !== null): ?>
        <div>
          <dt>لوكيشن العميل</dt>
          <dd><a href="<?= e(map_link((float) $order['lat'], (float) $order['lng'])) ?>" rel="noopener nofollow">افتحه على الخرايط</a></dd>
        </div>
      <?php endif; ?>
      <?php if ((int) ($order['eta_minutes'] ?? 0) > 0): ?>
        <div><dt>وقت التوصيل المحسوب</dt><dd><?= (int) $order['eta_minutes'] ?> دقيقة<?php $rem = eta_remaining($order); if ($rem !== null): ?> — فاضل <?= e(eta_text($rem)) ?><?php endif; ?></dd></div>
      <?php endif; ?>
      <?php if (!empty($order['note'])): ?>
        <div><dt>ملاحظات</dt><dd><?= e($order['note']) ?></dd></div>
      <?php endif; ?>
      <?php $cust = customer_by_phone((string) $order['phone']); ?>
      <?php if ($cust !== null && loyalty_on()): ?>
        <div><dt>كارت الولاء</dt><dd><?= (int) $cust['stamps'] ?>/<?= (int) stamps_needed() ?> ختم<?= (int) $cust['rewards'] > 0 ? ' — معاه ' . (int) $cust['rewards'] . ' مكافأة' : '' ?></dd></div>
      <?php endif; ?>
      <div><dt>وقت الطلب</dt><dd><?= e(ar_date((int) $order['created_at'])) ?></dd></div>
      <div><dt>رابط المتابعة</dt><dd><a href="<?= e(r('track', ['t' => $order['token']])) ?>">صفحة العميل</a></dd></div>
    </dl>

    <h2>سجل الطلب</h2>
    <ul class="events">
      <?php foreach (array_reverse($events) as $ev): ?>
        <li>
          <b><?= e(status_label((string) $ev['status'])) ?></b>
          <span><?= e(ar_date((int) $ev['created_at'])) ?></span>
          <?php if (!empty($ev['note'])): ?><em><?= e($ev['note']) ?></em><?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </aside>
</div>
