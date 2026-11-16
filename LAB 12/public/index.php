<?php
declare(strict_types=1);

require __DIR__ . '/../src/autoload.php';

use App\Config;
use App\Database\ConnectionFactory;
use App\Repository\InvoiceRepository;
use App\Security\Csrf;
use App\Validation\InvoiceValidator;

session_start();
Config::load(__DIR__ . '/../.env');

function render(string $template, array $vars = [], int $status = 200): never
{
    http_response_code($status);
    extract($vars);
    ob_start();
    require __DIR__ . '/../templates/' . $template . '.php';
    $content = ob_get_clean();
    require __DIR__ . '/../templates/layout.php';
    exit;
}

function redirect(string $url): never
{
    http_response_code(303);
    header('Location: ' . $url);
    exit;
}

function flash(string $message): void
{
    $_SESSION['flash'] = $message;
}

// ----- Маршрутизация: действие только из allowlist -----
$action  = $_GET['action'] ?? 'index';
$allowed = ['index', 'show', 'create', 'store', 'edit', 'update', 'delete', 'pay', 'payments'];
if (!in_array($action, $allowed, true)) {
    render('error', ['message' => 'Страница не найдена'], 404);
}
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
if (in_array($action, ['store', 'update', 'delete', 'pay'], true)) {
    if (!$isPost) {
        render('error', ['message' => 'Метод не разрешён'], 405);
    }
    if (!Csrf::verify($_POST['csrf'] ?? null)) {
        render('error', ['message' => 'Операция отклонена (CSRF)'], 403);
    }
}

// ----- Подключение к БД -----
try {
    $pdo = ConnectionFactory::create();
} catch (PDOException $e) {
    error_log('DB connection failed, code ' . $e->getCode()); // без DSN и пароля
    render('error', ['message' => 'Сервис временно недоступен'], 503);
}
$repo      = new InvoiceRepository($pdo);
$validator = new InvoiceValidator();

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$empty = ['number' => '', 'student' => '', 'amount' => '', 'status' => 'pending'];

try {
    switch ($action) {
        case 'index':
            $search  = trim((string) ($_GET['q'] ?? ''));
            $sort    = (string) ($_GET['sort'] ?? 'created_at');
            $perPage = 10;
            $total   = $repo->count($search);
            $pages   = max(1, (int) ceil($total / $perPage));
            $page    = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
            $items   = $repo->findAll($search, $sort, $perPage, ($page - 1) * $perPage);
            render('invoices/index', compact('items', 'search', 'sort', 'page', 'pages', 'total'));

        case 'show':
            $invoice = $id === false ? null : $repo->find($id);
            if ($invoice === null) {
                render('error', ['message' => 'Счёт не найден'], 404);
            }
            $history = $repo->paymentsByInvoice($invoice['id']);
            render('invoices/show', compact('invoice', 'history'));

        case 'create':
            render('invoices/form', ['invoice' => $empty, 'errors' => [], 'formAction' => '?action=store', 'title' => 'Новый счёт']);

        case 'store':
            [$errors, $clean] = $validator->validate($_POST);
            if ($errors === []) {
                try {
                    $newId = $repo->create($clean);
                    flash('Счёт создан.');
                    redirect('?action=show&id=' . $newId);
                } catch (PDOException $e) {
                    if (($e->errorInfo[1] ?? 0) !== 1062) {
                        throw $e;
                    }
                    $errors['number'] = 'Счёт с таким номером уже существует.';
                    render('invoices/form', ['invoice' => $clean, 'errors' => $errors, 'formAction' => '?action=store', 'title' => 'Новый счёт'], 409);
                }
            }
            render('invoices/form', ['invoice' => $clean, 'errors' => $errors, 'formAction' => '?action=store', 'title' => 'Новый счёт'], 422);

        case 'edit':
            $invoice = $id === false ? null : $repo->find($id);
            if ($invoice === null) {
                render('error', ['message' => 'Счёт не найден'], 404);
            }
            render('invoices/form', ['invoice' => $invoice, 'errors' => [], 'formAction' => '?action=update&id=' . $invoice['id'], 'title' => 'Изменить счёт']);

        case 'update':
            if ($id === false || $repo->find($id) === null) {
                render('error', ['message' => 'Счёт не найден'], 404);
            }
            [$errors, $clean] = $validator->validate($_POST);
            $formAction = '?action=update&id=' . $id;
            if ($errors === []) {
                try {
                    $repo->update($id, $clean);
                    flash('Изменения сохранены.');
                    redirect('?action=show&id=' . $id);
                } catch (PDOException $e) {
                    if (($e->errorInfo[1] ?? 0) !== 1062) {
                        throw $e;
                    }
                    $errors['number'] = 'Счёт с таким номером уже существует.';
                    render('invoices/form', ['invoice' => $clean, 'errors' => $errors, 'formAction' => $formAction, 'title' => 'Изменить счёт'], 409);
                }
            }
            render('invoices/form', ['invoice' => $clean, 'errors' => $errors, 'formAction' => $formAction, 'title' => 'Изменить счёт'], 422);

        case 'delete':
            if ($id === false || $repo->find($id) === null) {
                render('error', ['message' => 'Счёт не найден'], 404);
            }
            try {
                $repo->delete($id);
                flash('Счёт удалён.');
                redirect('?action=index');
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? 0) === 1451) { // есть связанные платежи
                    flash('Нельзя удалить счёт с историей платежей.');
                    redirect('?action=show&id=' . $id);
                }
                throw $e;
            }

        case 'pay':
            if ($id === false || $repo->find($id) === null) {
                render('error', ['message' => 'Счёт не найден'], 404);
            }
            $method = (string) ($_POST['method'] ?? '');
            if (!in_array($method, InvoiceValidator::METHODS, true)) {
                flash('Выберите способ оплаты.');
                redirect('?action=show&id=' . $id);
            }
            try {
                $repo->payWithPayment($id, $method);
                flash('Оплата принята, платёж записан в историю.');
            } catch (RuntimeException $e) {
                flash('Счёт уже оплачен или недоступен для оплаты.');
            }
            redirect('?action=show&id=' . $id);

        case 'payments':
            $payments = $repo->allPayments();
            render('invoices/payments', compact('payments'));
    }
} catch (Throwable $e) {
    error_log(get_class($e) . ': ' . $e->getMessage()); // диагностический журнал
    render('error', ['message' => 'Внутренняя ошибка. Попробуйте позже.'], 500);
}
