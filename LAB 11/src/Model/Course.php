<?php
declare(strict_types=1);

namespace University\Schedule\Model;

final readonly class Course
{
    public function __construct(
        public string $name,
        public string $type
    ) {
    }
}
