<?php
$sortLink = static fn(string $field, string $label): string =>
    '<a href="?action=index&q=' . urlencode($search) . '&sort=' . $field . '">' . e($label) . '</a>';
?>
<div class="card">
  <h1>Счета на оплату</h1>
  <form method="get" class="row" id="filter-form">
    <input type="hidden" name="action" value="index">
    <div><label for="q">Поиск (номер или студент)</label>
      <input id="q" name="q" value="<?= e($search) ?>" autocomplete="off"></div>
    <div><label for="sort">Сортировка</label>
      <select id="sort" name="sort">
        <?php foreach (['created_at' => 'По дате', 'number' => 'По номеру', 'student' => 'По студенту', 'amount' => 'По сумме', 'status' => 'По статусу'] as $k => $v): ?>
          <option value="<?= e($k) ?>" <?= $sort === $k ? 'selected' : '' ?>><?= e($v) ?></option>
        <?php endforeach; ?>
      </select></div>
    <noscript><button class="btn" type="submit">Применить</button></noscript>
  </form>
</div>

<div class="card wrap">
  <?php if ($items === []): ?>
    <p class="muted">Ничего не найдено.</p>
  <?php else: ?>
  <table>
    <thead><tr>
      <th>ID</th><th><?= $sortLink('number', 'Номер') ?></th><th><?= $sortLink('student', 'Студент') ?></th>
      <th><?= $sortLink('amount', 'Сумма') ?></th><th><?= $sortLink('status', 'Статус') ?></th><th></th>
    </tr></thead>
    <tbody>
    <?php foreach ($items as $row): ?>
      <tr>
        <td><?= (int) $row['id'] ?></td>
        <td><?= e($row['number']) ?></td>
        <td><?= e($row['student']) ?></td>
        <td><?= e(number_format((float) $row['amount'], 2, '.', ' ')) ?></td>
        <td><span class="badge <?= e($row['status']) ?>"><?= e(status_label($row['status'])) ?></span></td>
        <td><a href="?action=show&id=<?= (int) $row['id'] ?>">Открыть</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <p class="muted">Всего: <?= (int) $total ?>. Страница <?= (int) $page ?> из <?= (int) $pages ?>.</p>
  <?php if ($page > 1): ?>
    <a class="btn gray" href="?action=index&q=<?= urlencode($search) ?>&sort=<?= e($sort) ?>&page=<?= $page - 1 ?>">← Назад</a>
  <?php endif; ?>
  <?php if ($page < $pages): ?>
    <a class="btn" href="?action=index&q=<?= urlencode($search) ?>&sort=<?= e($sort) ?>&page=<?= $page + 1 ?>">Вперёд →</a>
  <?php endif; ?>
  <?php endif; ?>
</div>

<script>
(function () {
  var form = document.getElementById('filter-form');
  var q = document.getElementById('q');
  var sort = document.getElementById('sort');
  var timer;

  // Поиск: отправка через 0,4 с после последнего символа
  q.addEventListener('input', function () {
    clearTimeout(timer);
    timer = setTimeout(function () {
      try { sessionStorage.setItem('refocusQ', '1'); } catch (e) {}
      form.submit();
    }, 400);
  });

  // Сортировка: сразу при выборе
  sort.addEventListener('change', function () { form.submit(); });

  // После перезагрузки вернуть курсор в поле поиска
  try {
    if (sessionStorage.getItem('refocusQ') === '1') {
      sessionStorage.removeItem('refocusQ');
      q.focus();
      q.setSelectionRange(q.value.length, q.value.length);
    }
  } catch (e) {}
})();
</script>