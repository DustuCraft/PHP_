<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use University\Schedule\Model\Course;
use University\Schedule\Model\Teacher;
use University\Schedule\Model\Lesson;
use University\Schedule\Repository\InMemoryScheduleRepository;
use University\Schedule\Service\ScheduleService;

$repository = new InMemoryScheduleRepository();
$service = new ScheduleService($repository);

$service->addLesson(new Lesson(
    'Понедельник',
    '12:00',
    '12:50',
    new Course('PHP', 'Лекция'),
    'Корпус Б',
    '501-Б',
    new Teacher('Преподаватель')
));

if (count($service->allLessons()) !== 1) {
    throw new RuntimeException('Занятие не добавлено.');
}

if (count($service->search('PHP')) !== 1) {
    throw new RuntimeException('Поиск не работает.');
}

if (count($service->search('NoSQL')) !== 0) {
    throw new RuntimeException('Поиск вернул неверный результат.');
}

echo "Все проверки пройдены.\n";
