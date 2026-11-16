<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function status_label(string $status): string
{
    return match ($status) {
        'pending'   => 'Ожидает оплаты',
        'paid'      => 'Оплачен',
        'cancelled' => 'Отменён',
        default     => $status,
    };
}

function method_label(string $method): string
{
    return match ($method) {
        'cash'     => 'Наличные',
        'card'     => 'Карта',
        'transfer' => 'Перевод',
        default    => $method,
    };
}
