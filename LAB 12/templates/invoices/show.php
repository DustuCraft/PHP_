<?php use App\Security\Csrf; use App\Validation\InvoiceValidator; ?>
<div class="card">
  <h1>Счёт <?= e($invoice['number']) ?></h1>
  <p><b>Студент:</b> <?= e($invoice['student']) ?></p>
  <p><b>Сумма:</b> <?= e(number_format((float) $invoice['amount'], 2, '.', ' ')) ?></p>
  <p><b>Статус:</b> <span class="badge <?= e($invoice['status']) ?>"><?= e(status_label($invoice['status'])) ?></span></p>
  <p class="muted">Создан: <?= e($invoice['created_at']) ?> · Обновлён: <?= e($invoice['updated_at']) ?></p>

  <a class="btn" href="?action=edit&id=<?= (int) $invoice['id'] ?>">Изменить</a>
  <form class="inline" method="post" action="?action=delete&id=<?= (int) $invoice['id'] ?>"
        onsubmit="return confirm('Удалить счёт?');">
    <input type="hidden" name="csrf" value="<?= e(Csrf::token()) ?>">
    <button class="btn danger" type="submit">Удалить</button>
  </form>
  <a class="btn gray" href="?action=index">К списку</a>
</div>

<?php if ($invoice['status'] === 'pending'): ?>
<div class="card">
  <h2>Оплатить услугу</h2>
  <form method="post" action="?action=pay&id=<?= (int) $invoice['id'] ?>" class="row">
    <input type="hidden" name="csrf" value="<?= e(Csrf::token()) ?>">
    <div><label for="method">Способ оплаты</label>
      <select id="method" name="method">
        <?php foreach (InvoiceValidator::METHODS as $m): ?>
          <option value="<?= e($m) ?>"><?= e(method_label($m)) ?></option>
        <?php endforeach; ?>
      </select></div>
    <button class="btn" type="submit">Оплатить <?= e(number_format((float) $invoice['amount'], 2, '.', ' ')) ?></button>
  </form>
</div>
<?php endif; ?>

<div class="card wrap">
  <h2>История платежей по счёту</h2>
  <?php if ($history === []): ?>
    <p class="muted">Платежей пока нет.</p>
  <?php else: ?>
  <table>
    <thead><tr><th>ID платежа</th><th>Сумма</th><th>Способ</th><th>Дата</th></tr></thead>
    <tbody>
    <?php foreach ($history as $p): ?>
      <tr>
        <td><?= (int) $p['id'] ?></td>
        <td><?= e(number_format((float) $p['amount'], 2, '.', ' ')) ?></td>
        <td><?= e(method_label($p['method'])) ?></td>
        <td><?= e($p['paid_at']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>
