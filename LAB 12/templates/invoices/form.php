<?php use App\Security\Csrf; use App\Validation\InvoiceValidator; ?>
<div class="card">
  <h1><?= e($title) ?></h1>
  <form method="post" action="<?= e($formAction) ?>">
    <input type="hidden" name="csrf" value="<?= e(Csrf::token()) ?>">

    <label for="number">Номер счёта</label>
    <input id="number" name="number" value="<?= e($invoice['number']) ?>" placeholder="INV-0001">
    <?php if (isset($errors['number'])): ?><div class="error"><?= e($errors['number']) ?></div><?php endif; ?>

    <label for="student">Студент</label>
    <input id="student" name="student" value="<?= e($invoice['student']) ?>">
    <?php if (isset($errors['student'])): ?><div class="error"><?= e($errors['student']) ?></div><?php endif; ?>

    <label for="amount">Сумма</label>
    <input id="amount" name="amount" value="<?= e($invoice['amount']) ?>" placeholder="150000.00">
    <?php if (isset($errors['amount'])): ?><div class="error"><?= e($errors['amount']) ?></div><?php endif; ?>

    <label for="status">Статус</label>
    <select id="status" name="status">
      <?php foreach (InvoiceValidator::STATUSES as $s): ?>
        <option value="<?= e($s) ?>" <?= $invoice['status'] === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (isset($errors['status'])): ?><div class="error"><?= e($errors['status']) ?></div><?php endif; ?>

    <p><button class="btn" type="submit">Сохранить</button>
       <a class="btn gray" href="?action=index">Отмена</a></p>
  </form>
</div>
