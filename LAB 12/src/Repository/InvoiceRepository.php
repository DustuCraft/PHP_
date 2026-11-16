<?php
declare(strict_types=1);

namespace App\Repository;

use PDO;
use RuntimeException;

final class InvoiceRepository
{
    public const SORTS = ['number', 'student', 'amount', 'status', 'created_at'];

    public function __construct(private PDO $pdo) {}

    // ---------- CREATE ----------
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO invoices (number, student, amount, status)
             VALUES (:number, :student, :amount, :status)'
        );
        $stmt->execute($data);
        return (int) $this->pdo->lastInsertId();
    }

    // ---------- READ one ----------
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, number, student, amount, status, created_at, updated_at
             FROM invoices WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    // ---------- READ list ----------
    public function findAll(
        string $search = '',
        string $sort = 'created_at',
        int $limit = 10,
        int $offset = 0,
    ): array {
        if (!in_array($sort, self::SORTS, true)) {
            $sort = 'created_at';
        }
        // Нативные prepared statements не позволяют повторять одно имя :search,
        // поэтому используются два разных плейсхолдера.
        $sql = "SELECT id, number, student, amount, status, created_at
                FROM invoices
                WHERE number LIKE :s1 OR student LIKE :s2
                ORDER BY $sort, id
                LIMIT :limit OFFSET :offset";
        $stmt = $this->pdo->prepare($sql);
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $stmt->bindValue('s1', $like, PDO::PARAM_STR);
        $stmt->bindValue('s2', $like, PDO::PARAM_STR);
        $stmt->bindValue('limit', max(1, min($limit, 100)), PDO::PARAM_INT);
        $stmt->bindValue('offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function count(string $search = ''): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM invoices WHERE number LIKE :s1 OR student LIKE :s2'
        );
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $stmt->execute(['s1' => $like, 's2' => $like]);
        return (int) $stmt->fetchColumn();
    }

    // ---------- UPDATE ----------
    public function update(int $id, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE invoices
             SET number = :number, student = :student,
                 amount = :amount, status = :status
             WHERE id = :id'
        );
        $stmt->execute(['id' => $id] + $data);
        // rowCount() = 0 возможен при тех же значениях, поэтому проверяем наличие записи
        return $this->find($id) !== null;
    }

    // ---------- DELETE ----------
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM invoices WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() === 1;
    }

    // ---------- ТРАНЗАКЦИЯ: оплата + запись в историю платежей ----------
    /**
     * @param bool $simulateFailure только для теста rollback: ломает второй шаг
     * @return int ID созданного платежа
     */
    public function payWithPayment(int $id, string $method, bool $simulateFailure = false): int
    {
        try {
            $this->pdo->beginTransaction();

            // Шаг 1: счёт pending -> paid (условие защищает от повторной оплаты)
            $update = $this->pdo->prepare(
                "UPDATE invoices SET status = 'paid'
                 WHERE id = :id AND status = 'pending'"
            );
            $update->execute(['id' => $id]);
            if ($update->rowCount() !== 1) {
                throw new RuntimeException('Invoice not found or not payable');
            }

            if ($simulateFailure) {
                throw new RuntimeException('Simulated failure of step 2');
            }

            // Шаг 2: запись платежа в историю (сумма берётся из счёта)
            $insert = $this->pdo->prepare(
                'INSERT INTO payments (invoice_id, amount, method)
                 SELECT id, amount, :method FROM invoices WHERE id = :id'
            );
            $insert->execute(['method' => $method, 'id' => $id]);
            $paymentId = (int) $this->pdo->lastInsertId();

            $this->pdo->commit();
            return $paymentId;
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    // ---------- ИСТОРИЯ ПЛАТЕЖЕЙ ----------
    public function paymentsByInvoice(int $invoiceId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, invoice_id, amount, method, paid_at
             FROM payments WHERE invoice_id = :id ORDER BY paid_at DESC, id DESC'
        );
        $stmt->execute(['id' => $invoiceId]);
        return $stmt->fetchAll();
    }

    public function allPayments(int $limit = 100): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.id, p.invoice_id, i.number, i.student, p.amount, p.method, p.paid_at
             FROM payments p JOIN invoices i ON i.id = p.invoice_id
             ORDER BY p.paid_at DESC, p.id DESC LIMIT :limit'
        );
        $stmt->bindValue('limit', max(1, min($limit, 500)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
