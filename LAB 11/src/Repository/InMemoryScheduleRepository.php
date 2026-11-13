<?php
declare(strict_types=1);

namespace University\Schedule\Repository;

use University\Schedule\Contract\ScheduleRepositoryInterface;
use University\Schedule\Model\Lesson;

final class InMemoryScheduleRepository implements ScheduleRepositoryInterface
{
    /** @var list<Lesson> */
    private array $lessons = [];

    public function add(Lesson $lesson): void
    {
        $this->lessons[] = $lesson;
    }

    public function all(): array
    {
        return $this->lessons;
    }

    public function findByCourse(string $query): array
    {
        return array_values(array_filter(
            $this->lessons,
            static fn (Lesson $lesson): bool =>
                mb_stripos($lesson->course->name, $query) !== false
        ));
    }
}
