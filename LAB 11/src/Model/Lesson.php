<?php
declare(strict_types=1);

namespace University\Schedule\Model;

final readonly class Lesson
{
    public function __construct(
        public string $day,
        public string $start,
        public string $end,
        public Course $course,
        public string $building,
        public string $room,
        public Teacher $teacher
    ) {
    }

    public function toArray(): array
    {
        return [
            'day' => $this->day,
            'start' => $this->start,
            'end' => $this->end,
            'course' => $this->course->name,
            'type' => $this->course->type,
            'building' => $this->building,
            'room' => $this->room,
            'teacher' => $this->teacher->name
        ];
    }
}
