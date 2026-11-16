<?php
use App\Security\Csrf;
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?><!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Оплата счетов</title>
<style>
  :root { --bg:#f6f7fb; --card:#fff; --text:#1f2430; --muted:#6b7280; --accent:#2563eb; --ok:#15803d; --err:#b91c1c; --line:#e5e7eb; }
  @media (prefers-color-scheme: dark) {
    :root { --bg:#12151c; --card:#1b1f29; --text:#e5e7eb; --muted:#9ca3af; --accent:#60a5fa; --ok:#4ade80; --err:#f87171; --line:#2b3140; }
  }
  * { box-sizing: border-box; }
  body { margin:0; font:16px/1.5 system-ui, sans-serif; background:var(--bg); color:var(--text); }
  header { background:var(--card); border-bottom:1px solid var(--line); }
  nav, main { max-width:960px; margin:0 auto; padding:14px 16px; }
  nav a { margin-right:16px; color:var(--accent); text-decoration:none; font-weight:600; }
  .card { background:var(--card); border:1px solid var(--line); border-radius:10px; padding:20px; margin-bottom:16px; }
  table { width:100%; border-collapse:collapse; }
  th, td { text-align:left; padding:8px; border-bottom:1px solid var(--line); }
  th a { color:inherit; text-decoration:none; }
  .wrap { overflow-x:auto; }
  input, select { width:100%; padding:8px; border:1px solid var(--line); border-radius:6px; background:var(--bg); color:var(--text); font:inherit; }
  label { display:block; margin:12px 0 4px; font-weight:600; }
  .btn { display:inline-block; padding:8px 14px; border:0; border-radius:6px; background:var(--accent); color:#fff; font:inherit; cursor:pointer; text-decoration:none; }
  .btn.danger { background:var(--err); }
  .btn.gray { background:var(--muted); }
  .error { color:var(--err); font-size:14px; }
  .flash { background:var(--card); border-left:4px solid var(--ok); padding:10px 14px; margin-bottom:16px; border-radius:6px; }
  .badge { padding:2px 8px; border-radius:99px; font-size:13px; border:1px solid var(--line); }
  .paid { color:var(--ok); } .cancelled { color:var(--err); }
  .muted { color:var(--muted); }
  .row { display:flex; gap:8px; flex-wrap:wrap; align-items:end; }
  .row > * { flex:1; min-width:140px; } .row .btn { flex:0 0 auto; }
  form.inline { display:inline; }
</style>
</head>
<body>
<header><nav>
  <a href="?action=index">Счета</a>
  <a href="?action=create">Новый счёт</a>
  <a href="?action=payments">История платежей</a>
</nav></header>
<main>
  <?php if ($flash): ?><div class="flash"><?= e($flash) ?></div><?php endif; ?>
  <?= $content ?>
</main>
</body>
</html>
