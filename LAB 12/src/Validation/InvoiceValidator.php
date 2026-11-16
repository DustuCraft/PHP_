<?php
declare(strict_types=1);

namespace App\Validation;

final class InvoiceValidator
{
    public const STATUSES = ['pending', 'paid', 'cancelled'];
    public const METHODS  = ['cash', 'card', 'transfer'];

    /** @return array{0: array<string,string>, 1: array<string,string>} [errors, clean] */
    public function validate(array $input): array
    {
        $number  = strtoupper(trim((string) ($input['number'] ?? '')));
        $student = trim((string) ($input['student'] ?? ''));
        $amount  = str_replace(',', '.', trim((string) ($input['amount'] ?? '')));
        $status  = (string) ($input['status'] ?? 'pending');

        $errors = [];
        if (!preg_match('/^[A-Z]{2,5}-[0-9]{4,8}$/', $number)) {
            $errors['number'] = 'Формат номера: INV-0001.';
        }
        if ($student === '' || mb_strlen($student) > 120) {
            $errors['student'] = 'Студент обязателен, максимум 120 символов.';
        }
        if (!preg_match('/^[0-9]{1,8}(\.[0-9]{1,2})?$/', $amount) || (float) $amount <= 0) {
            $errors['amount'] = 'Сумма: положительное число, до 2 знаков после точки.';
        }
        if (!in_array($status, self::STATUSES, true)) {
            $errors['status'] = 'Недопустимый статус.';
        }

        return [$errors, [
            'number' => $number, 'student' => $student,
            'amount' => $amount, 'status' => $status,
        ]];
    }
}
