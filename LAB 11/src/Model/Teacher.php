<?php
declare(strict_types=1);

namespace University\Schedule\Model;

final readonly class Teacher
{
    public function __construct(
        public string $name
    ) {
    }
}
