<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Almaty');

require dirname(__DIR__) . '/vendor/autoload.php';

use University\Schedule\Model\Course;
use University\Schedule\Model\Teacher;
use University\Schedule\Model\Lesson;
use University\Schedule\Repository\InMemoryScheduleRepository;
use University\Schedule\Service\ScheduleService;

$repository = new InMemoryScheduleRepository();
$schedule = new ScheduleService($repository);

$lessons = [
    ['Понедельник','12:00','12:50','Проектирование и применение NoSQL-технологий','Лекция','Корпус Б','501-Б','Рашидинов Д.Р.'],
    ['Понедельник','13:05','13:55','NoSQL-технологии','Лабораторная','Корпус С','401-С','Рашидинов Д.Р.'],
    ['Понедельник','14:10','15:00','NoSQL-технологии','Лабораторная','Корпус С','401-С','Рашидинов Д.Р.'],
    ['Понедельник','15:10','16:00','Программирование на PHP','Лабораторная','Корпус С','404-С','Рашидинов Д.Р.'],
    ['Понедельник','16:10','17:00','Программирование на PHP','Лабораторная','Корпус С','404-С','Рашидинов Д.Р.'],

    ['Вторник','12:00','12:50','Визуальное программирование','Лекция','Корпус Б','501-Б','Рашидинов Д.Р.'],
    ['Вторник','13:05','13:55','Визуальное программирование','Лабораторная','Корпус С','404-С','Рашидинов Д.Р.'],
    ['Вторник','14:10','15:00','Визуальное программирование','Лабораторная','Корпус С','404-С','Рашидинов Д.Р.'],
    ['Вторник','16:10','17:00','Компьютерные сети','Лабораторная','ГУК','510-1','Сексембаева Н.С.'],
    ['Вторник','17:10','18:00','Компьютерные сети','Лабораторная','ГУК','510-1','Сексембаева Н.С.'],

    ['Среда','18:10','19:00','Компьютерные сети','Лекция','Онлайн','Онлайн','Титова Н.В.'],

    ['Четверг','08:30','09:20','Программирование на PHP','Лекция','Корпус Б','501-Б','Рашидинов Д.Р.'],
    ['Четверг','09:35','10:25','Основы информационной безопасности','Лекция','Корпус Б','501-Б','Казангапова Б.А.'],
    ['Четверг','10:40','11:30','Основы информационной безопасности','Лабораторная','Корпус Б','316-Б','Казангапова Б.А.'],
    ['Четверг','12:00','12:50','Основы информационной безопасности','Лабораторная','Корпус Б','316-Б','Казангапова Б.А.'],

    ['Пятница','15:10','16:00','Основы исследования операций','Лекция','Корпус С','504-С','Казангапова Б.А.'],
    ['Пятница','16:10','17:00','Основы исследования операций','Лабораторная','Корпус С','505-С','Казангапова Б.А.'],
    ['Пятница','17:10','18:00','Основы исследования операций','Лабораторная','Корпус С','505-С','Казангапова Б.А.']
];

foreach ($lessons as [$day, $start, $end, $name, $type, $building, $room, $teacher]) {
    $schedule->addLesson(new Lesson(
        $day,
        $start,
        $end,
        new Course($name, $type),
        $building,
        $room,
        new Teacher($teacher)
    ));
}

$search = trim((string)($_GET['search'] ?? ''));
$allLessons = $search === '' ? $schedule->allLessons() : $schedule->search($search);
$data = array_map(static fn (Lesson $lesson): array => $lesson->toArray(), $allLessons);

$days = ['Понедельник', 'Вторник', 'Среда', 'Четверг', 'Пятница'];
$grouped = [];
foreach ($days as $day) {
    $grouped[$day] = array_values(array_filter($data, static fn(array $item): bool => $item['day'] === $day));
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Моё расписание</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="top">
    <div>
        <p class="eyebrow">УНИВЕРСИТЕТСКОЕ РАСПИСАНИЕ</p>
        <h1>Моё расписание</h1>
        <p class="subtitle">Занятия на неделю</p>
    </div>
    <div class="clock-box">
        <span class="clock-label">Текущее время</span>
        <strong id="clock">--:--:--</strong>
    </div>
</header>

<main>
    <section class="toolbar">
        <form method="get" class="search">
            <input type="search" name="search" placeholder="Найти предмет..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit">Найти</button>
            <?php if ($search !== ''): ?>
                <a class="reset" href="index.php">Сбросить</a>
            <?php endif; ?>
        </form>
        <div class="legend">
            <span><i class="dot green"></i> Скоро начало (10 минут)</span>
            <span><i class="dot blue"></i> Идёт сейчас</span>
        </div>
    </section>

    <?php if ($search !== '' && count($data) === 0): ?>
        <div class="empty">По запросу «<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>» ничего не найдено.</div>
    <?php endif; ?>

    <div class="days">
        <?php foreach ($grouped as $day => $items): ?>
            <?php if (count($items) > 0): ?>
                <section class="day-section">
                    <h2><?= htmlspecialchars($day, ENT_QUOTES, 'UTF-8') ?></h2>
                    <div class="lesson-list">
                        <?php foreach ($items as $item): ?>
                            <article class="lesson"
                                data-day="<?= htmlspecialchars($item['day'], ENT_QUOTES, 'UTF-8') ?>"
                                data-start="<?= htmlspecialchars($item['start'], ENT_QUOTES, 'UTF-8') ?>"
                                data-end="<?= htmlspecialchars($item['end'], ENT_QUOTES, 'UTF-8') ?>">
                                <div class="time">
                                    <strong><?= htmlspecialchars($item['start']) ?></strong>
                                    <span><?= htmlspecialchars($item['end']) ?></span>
                                </div>
                                <div class="lesson-info">
                                    <div class="lesson-heading">
                                        <h3><?= htmlspecialchars($item['course'], ENT_QUOTES, 'UTF-8') ?></h3>
                                        <span class="type"><?= htmlspecialchars($item['type'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p><?= htmlspecialchars($item['building']) ?> · ауд. <?= htmlspecialchars($item['room']) ?></p>
                                    <p class="teacher"><?= htmlspecialchars($item['teacher']) ?></p>
                                </div>
                                <div class="status">По расписанию</div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</main>
<footer>Расписание повторяется каждую неделю · Время Алматы</footer>

<script>
const dayNames = ['Воскресенье', 'Понедельник', 'Вторник', 'Среда', 'Четверг', 'Пятница', 'Суббота'];

function updateClockAndLessons() {
    const now = new Date();
    document.getElementById('clock').textContent = now.toLocaleTimeString('ru-RU', {
        hour: '2-digit', minute: '2-digit', second: '2-digit'
    });
    const todayName = dayNames[now.getDay()];
    const currentMinutes = now.getHours() * 60 + now.getMinutes() + now.getSeconds() / 60;

    document.querySelectorAll('.lesson').forEach(card => {
        card.classList.remove('soon', 'active');
        const status = card.querySelector('.status');

        if (card.dataset.day !== todayName) {
            status.textContent = 'По расписанию';
            return;
        }

        const [startHour, startMinute] = card.dataset.start.split(':').map(Number);
        const [endHour, endMinute] = card.dataset.end.split(':').map(Number);
        const start = startHour * 60 + startMinute;
        const end = endHour * 60 + endMinute;
        const remaining = start - currentMinutes;

        if (currentMinutes >= start && currentMinutes < end) {
            card.classList.add('active');
            status.textContent = 'Идёт сейчас';
        } else if (remaining > 0 && remaining <= 10) {
            card.classList.add('soon');
            status.textContent = 'До начала ' + Math.ceil(remaining) + ' мин.';
        } else if (remaining > 10) {
            status.textContent = 'Скоро';
        } else {
            status.textContent = 'Завершено';
        }
    });
}

updateClockAndLessons();
setInterval(updateClockAndLessons, 1000);
</script>
</body>
</html>
