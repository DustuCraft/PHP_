<div class="card wrap">
  <h1>История всех платежей</h1>
  <?php if ($payments === []): ?>
    <p class="muted">Платежей пока нет.</p>
  <?php else: ?>
  <table>
    <thead><tr><th>ID</th><th>Счёт</th><th>Студент</th><th>Сумма</th><th>Способ</th><th>Дата</th></tr></thead>
    <tbody>
    <?php foreach ($payments as $p): ?>
      <tr>
        <td><?= (int) $p['id'] ?></td>
        <td><a href="?action=show&id=<?= (int) $p['invoice_id'] ?>"><?= e($p['number']) ?></a></td>
        <td><?= e($p['student']) ?></td>
        <td><?= e(number_format((float) $p['amount'], 2, '.', ' ')) ?></td>
        <td><?= e(method_label($p['method'])) ?></td>
        <td><?= e($p['paid_at']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>
