<?php
declare(strict_types=1);

namespace University\Schedule\Service;

use University\Schedule\Contract\ScheduleRepositoryInterface;
use University\Schedule\Model\Lesson;

final readonly class ScheduleService
{
    public function __construct(
        private ScheduleRepositoryInterface $repository
    ) {
    }

    public function addLesson(Lesson $lesson): void
    {
        $this->repository->add($lesson);
    }

    /** @return list<Lesson> */
    public function allLessons(): array
    {
        return $this->repository->all();
    }

    /** @return list<Lesson> */
    public function search(string $query): array
    {
        if (trim($query) === '') {
            return $this->allLessons();
        }

        return $this->repository->findByCourse(trim($query));
    }
}
