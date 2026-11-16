<?php
declare(strict_types=1);

require __DIR__ . '/../src/autoload.php';

use App\Config;
use App\Database\ConnectionFactory;
use App\Repository\InvoiceRepository;
use App\Validation\InvoiceValidator;

Config::load(__DIR__ . '/../.env');
$pdo  = ConnectionFactory::create();
$repo = new InvoiceRepository($pdo);
$val  = new InvoiceValidator();

$cleanup = static function () use ($pdo): void {
    $pdo->exec("DELETE FROM payments WHERE invoice_id IN (SELECT id FROM invoices WHERE number LIKE 'TST-%')");
    $pdo->exec("DELETE FROM invoices WHERE number LIKE 'TST-%'");
};
$cleanup();

$passed = 0; $total = 0;
$check = static function (string $name, bool $ok) use (&$passed, &$total): void {
    $total++; $passed += $ok ? 1 : 0;
    printf("%2d. [%s] %s\n", $total, $ok ? 'PASS' : 'FAIL', $name);
};

$data = ['number' => 'TST-0001', 'student' => 'Тест Студент', 'amount' => '1000.00', 'status' => 'pending'];

// 1 Корректное создание
$id = $repo->create($data);
$check('Корректное создание: получен ID', $id > 0);

// 2 Пустое поле — ошибка до SQL
[$errors] = $val->validate(['number' => '', 'student' => '', 'amount' => '', 'status' => 'pending']);
$check('Пустые поля дают ошибки валидации', isset($errors['number'], $errors['student'], $errors['amount']));

// 3 Дубликат номера
$dup = false;
try { $repo->create($data); } catch (PDOException $e) { $dup = ($e->errorInfo[1] ?? 0) === 1062; }
$check('Дубликат номера (код 1062)', $dup);

// 4 Чтение существующего
$check('Чтение существующего ID', ($repo->find($id)['number'] ?? '') === 'TST-0001');

// 5 Неизвестный ID
$check('Неизвестный ID -> null', $repo->find(999999999) === null);

// 6 Изменение
$repo->update($id, ['number' => 'TST-0001', 'student' => 'Новый Студент', 'amount' => '2000.50', 'status' => 'pending']);
$row = $repo->find($id);
$check('Изменение значений сохранено', $row['student'] === 'Новый Студент' && $row['amount'] === '2000.50');

// 7 Прежние значения
$check('Update с теми же значениями без ложной ошибки',
    $repo->update($id, ['number' => 'TST-0001', 'student' => 'Новый Студент', 'amount' => '2000.50', 'status' => 'pending']));

// 8 Удаление
$id2 = $repo->create(['number' => 'TST-0002'] + $data);
$check('Удаление: удалена одна строка', $repo->delete($id2) && $repo->find($id2) === null);

// 9 SQL-фрагмент в поиске
$check("SQL-фрагмент в поиске обработан как текст", $repo->findAll("' OR 1=1 --") === [] && $repo->count("' OR 1=1 --") === 0);

// 10 XSS
$check('<script> экранируется', e('<script>alert(1)</script>') === '&lt;script&gt;alert(1)&lt;/script&gt;');

// 11 Неверная сортировка
$ok = true;
try { $repo->findAll('', 'id; DROP TABLE invoices'); } catch (Throwable) { $ok = false; }
$check('Неверная сортировка -> поле по умолчанию', $ok);

// 12 Rollback при ошибке второго шага
$rb = false;
try { $repo->payWithPayment($id, 'card', true); } catch (RuntimeException) { $rb = true; }
$check('Rollback: статус остался pending, платежа нет',
    $rb && $repo->find($id)['status'] === 'pending' && $repo->paymentsByInvoice($id) === []);

// 13 Успешная оплата + история
$pid = $repo->payWithPayment($id, 'card');
$hist = $repo->paymentsByInvoice($id);
$check('Оплата: статус paid и запись в payments',
    $pid > 0 && $repo->find($id)['status'] === 'paid' && count($hist) === 1 && $hist[0]['amount'] === '2000.50');

// 14 Повторная оплата запрещена
$twice = false;
try { $repo->payWithPayment($id, 'card'); } catch (RuntimeException) { $twice = true; }
$check('Повторная оплата отклонена, платёж один', $twice && count($repo->paymentsByInvoice($id)) === 1);

$cleanup();
echo "\nИтого: $passed / $total\n";
exit($passed === $total ? 0 : 1);
