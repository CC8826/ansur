<?php
// Page frame: side menu, top bar, messages and icons.
declare(strict_types=1);
const ICONS = [
    'home' => '<path d="M4 11l8-7 8 7v9h-5v-6H9v6H4z"/>', 'grid' => '<path d="M4 13h6V4H4zM14 20h6v-9h-6zM4 20h6v-3H4zM14 7h6V4h-6z"/>', 'file' => '<path d="M7 3h7l5 5v13H7zM14 3v5h5M10 13h6M10 17h4"/>',
    'cash' => '<path d="M3 7h18v11H3z"/><circle cx="12" cy="12.500" r="2.500"/><path d="M6 10v.01M18 15v.01"/>', 'people' => '<circle cx="9" cy="8" r="3.500"/><path d="M3 20c0-3.500 2.700-6 6-6s6 2.500 6 6M16 4.500a3.500 3.500 0 0 1 0 7M18 14.500c2 .8 3 2.800 3 5.500"/>',
    'box' => '<path d="M4 8l8-4 8 4v8l-8 4-8-4zM4 8l8 4 8-4M12 12v8"/>', 'dials' => '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>', 'clock' => '<circle cx="12" cy="12" r="8"/><path d="M12 8v4.500l3 2"/>',
    'bell' => '<path d="M6 16V11a6 6 0 0 1 12 0v5l1.500 2h-15zM10 20.500h4"/>', 'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.500-7 8-7s8 3 8 7"/>', 'moon' => '<path d="M20 14.500A8.500 8.500 0 0 1 9.500 4 8.500 8.500 0 1 0 20 14.500z"/>',
    'out' => '<path d="M10 4H5v16h5M14 8l4 4-4 4M18 12H9"/>', 'plus' => '<path d="M12 5v14M5 12h14"/>', 'shield' => '<path d="M12 3l8 3v6c0 5-3.500 8-8 9-4.500-1-8-4-8-9V6zM9 12l2 2 4-4"/>', 'bolt' => '<path d="M13 3L5 14h6l-1 7 8-11h-6z"/>', 'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
];
function icon(string $n): string { return '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true">' . ICONS[$n] . '</svg>'; }
function asset(string $f): string { return url("assets/$f") . '?v=' . filemtime(dirname(__DIR__) . "/assets/$f"); }
function avatar(string $name): string {
    $w = preg_split('/\s+/', trim($name)); $t = mb_strtoupper(mb_substr($w[0], 0, 1) . mb_substr($w[1] ?? '', 0, 1)); $c = ['#f5bd45', '#c3e2cf', '#7fc09c'];
    return '<span class="av" aria-hidden="true" style="background:' . $c[crc32($name) % 3] . '">' . e($t) . '</span>';
}
function pill(string $status): string {
    $m = ['active' => ['Paying', 'ok'], 'settled' => ['Paid off', 'blue'], 'replaced' => ['Moved to a new plan', 'dim'], 'calm' => ['Calm', 'ok'], 'watch' => ['Watch', 'mid'], 'act' => ['Act now', 'bad'], 'open' => ['Waiting for a reply', 'mid'], 'accepted' => ['Accepted', 'ok'], 'declined' => ['Turned down', 'dim'], 'paused' => ['Paused', 'bad'],
        'on' => ['Active', 'ok'], 'off' => ['Switched off', 'dim'], 'customer' => ['Customer', 'blue'], 'analyst' => ['Analyst', 'mid'], 'admin' => ['Admin', 'ok']][$status] ?? [$status, 'dim'];
    return '<span class="pill ' . $m[1] . '">' . e($m[0]) . '</span>';
}
function late_pill(int $d): string { return $d <= 0 ? '' : '<span class="pill ' . ($d >= 30 ? 'bad' : 'mid') . '">' . plural($d, 'day') . ' late</span>'; }
function kpi(string $label, string $value, string $sub = '', string $kind = ''): string { return '<div class="kpi ' . $kind . '"><span>' . e($label) . '</span><strong>' . e($value) . '</strong>' . ($sub !== '' ? '<small>' . e($sub) . '</small>' : '') . '</div>'; }

// Every page except the first one has a way back. Detail pages go to their list.
function back_link(): string {
    $u = me(); $at = basename(dirname($_SERVER['SCRIPT_NAME'])) . '/' . basename($_SERVER['SCRIPT_NAME']); $front = in_array($at, ['my/index.php', 'staff/index.php'], true);
    if (basename($at) === 'index.php' && !$front) return '';
    $list = ['my/plan.php' => ['my/plans.php', 'my plans'], 'staff/customer.php' => ['staff/customers.php', 'customers']];
    if ($at === 'my/plans.php' && $_GET) $to = ['my/plans.php', 'my plans']; elseif (str_starts_with($at, 'admin/') && (in('id') || in('new'))) $to = [$at, 'the list'];
    elseif (!$u || $front) $to = ['index.php', 'website']; else $to = $list[$at] ?? [home(), $u['role'] === 'customer' ? 'my home' : 'dashboard'];
    return '<a class="back" href="' . url($to[0]) . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12H5M11 6l-6 6 6 6"/></svg>Back to ' . e($to[1]) . '</a>';
}
function top(string $title, string $active = '', bool $plain = false): void {
    $u = me(); $fl = $_SESSION['flash'] ?? []; unset($_SESSION['flash']);
    $menu = !$u || $plain ? [] : ($u['role'] === 'customer'
        ? [['my/index.php', 'home', 'My home', 'home'], ['my/whatif.php', 'bolt', 'If I buy this', 'whatif'], ['my/wishes.php', 'moon', 'Sleep on it', 'wishes'], ['my/plans.php', 'file', 'My plans', 'plans'], ['my/money.php', 'cash', 'My money', 'money'], ['account.php', 'user', 'My account', 'account']]
        : [['staff/index.php', 'grid', 'Dashboard', 'dash'], ['staff/customers.php', 'people', 'Customers', 'customers'], ['staff/actions.php', 'clock', 'Actions and results', 'actions']]);
    if ($u && !$plain && $u['role'] === 'admin') array_push($menu, ['admin/rules.php', 'dials', 'Warning signs', 'rules'], ['admin/providers.php', 'box', 'Pay later apps', 'providers'], ['admin/users.php', 'shield', 'Users and roles', 'users'], ['admin/audit.php', 'file', 'Audit log', 'audit']);
    $wait = $u && !$plain && $u['role'] !== 'customer' ? (int) val("SELECT COUNT(*) FROM risk_scores WHERE band = 'act' AND scored_on = CURDATE()") : 0;
    ?><!DOCTYPE html>
<html lang="en" data-theme="light"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($title) ?> | <?= APP_NAME ?></title>
<link rel="icon" href="<?= asset('icon.svg') ?>"><link rel="stylesheet" href="<?= asset('app.css') ?>"><script src="<?= asset('app.js') ?>" defer></script></head>
<body class="<?= $menu ? 'app' : 'open' ?>">
<?php if ($menu): $new = (int) val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$u['user_id']]); ?>
<aside id="side"><a class="logo" href="<?= url(home()) ?>"><?= logo() ?></a><nav aria-label="Main">
<?php foreach ($menu as [$href, $ic, $label, $key]): if ($key === 'rules') echo '<p>Admin</p>'; ?><a href="<?= url($href) ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>><?= icon($ic) . e($label) . ($key === 'customers' && $wait ? "<b>$wait</b>" : '') ?></a><?php endforeach ?>
</nav><div class="who"><?= avatar($u['full_name']) ?><div><strong><?= e($u['full_name']) ?></strong><small><?= e(ucfirst($u['role'])) ?></small></div></div></aside>
<header id="bar"><button class="iconb" id="menu" aria-label="Open the menu"><?= icon('menu') ?></button><h1><?= e($title) ?></h1><div>
<button class="iconb" id="theme" aria-label="Switch between dark and light"><?= icon('moon') ?></button>
<a class="iconb" href="<?= url('notifications.php') ?>" aria-label="Notifications, <?= $new ?> new"><?= icon('bell') . ($new ? "<b>$new</b>" : '') ?></a>
<a class="iconb" href="<?= url('account.php') ?>" aria-label="My account"><?= icon('user') ?></a>
<form method="post" action="<?= url('logout.php') ?>"><?= csrf() ?><button class="iconb" aria-label="Sign out"><?= icon('out') ?></button></form></div></header>
<?php else: ?><header id="pub"><a class="logo" href="<?= url() ?>"><?= logo() ?></a><nav><button class="iconb" id="theme" aria-label="Switch between dark and light"><?= icon('moon') ?></button><?php if ($u): ?><a class="btn pri" href="<?= url(home()) ?>">Open my account</a><?php else: ?><a class="btn ghost" href="<?= url('login.php') ?>">Sign in</a><a class="btn pri" href="<?= url('register.php') ?>">Create account</a><?php endif ?></nav></header><?php endif ?>
<main><?= back_link() ?><?php foreach ($fl as [$m, $k]): ?><div class="flash <?= $k ?>" role="status"><?= e($m) ?></div><?php endforeach;
}
function logo(): string { return '<svg viewBox="0 0 32 32" aria-hidden="true"><rect width="32" height="32" rx="10" fill="#0b4a33"/><g fill="#f5bd45"><rect x="7" y="17" width="4.500" height="8" rx="1.500"/><rect x="13.750" y="12" width="4.500" height="13" rx="1.500"/><rect x="20.500" y="7" width="4.500" height="18" rx="1.500" fill="#fff"/></g></svg>' . APP_NAME; }
function foot(): void { echo '</main><dialog id="ask"><p></p><div class="row"><button class="btn danger" value="yes">Yes, continue</button><button class="btn" value="no">Cancel</button></div></dialog><div id="tip" hidden></div></body></html>'; }

// Form fields
function input(string $name, string $label, mixed $value = '', array $err = [], string $attr = '', string $help = '', string $type = 'text'): string {
    return '<label for="' . $name . '"><span>' . e($label) . '</span><input id="' . $name . '" name="' . $name . '" type="' . $type . '" value="' . ($type === 'password' ? '' : e($value)) . '" ' . $attr . (isset($err[$name]) ? ' aria-invalid="true"' : '') . '>' . ($help ? '<small>' . e($help) . '</small>' : '') . (isset($err[$name]) ? '<em>' . e($err[$name]) . '</em>' : '') . '</label>';
}
function lives(string $now): string { $o = ''; foreach (['student' => ['I’m a student', 'Allowance, PTPTN, part-time'], 'working' => ['I’m working', 'Salary, gigs, side income']] as $k => [$t, $s]) $o .= '<label><input type="radio" name="life" value="' . $k . '"' . ($k === $now ? ' checked' : '') . '><span>' . $t . '<small>' . $s . '</small></span></label>'; return '<fieldset class="lives"><legend>Which one is you?</legend>' . $o . '</fieldset>'; }
function money(string $name, string $label, mixed $value, array $err = [], string $help = ''): string { return input($name, $label, $value, $err, 'step="any" min="0" inputmode="decimal" required', $help, 'number'); }
function select(string $name, string $label, array $opts, mixed $value = '', array $err = [], string $attr = ''): string {
    $o = ''; foreach ($opts as $k => $t) $o .= '<option value="' . e($k) . '"' . ((string) $k === (string) $value ? ' selected' : '') . '>' . e($t) . '</option>';
    return '<label for="' . $name . '"><span>' . e($label) . '</span><select id="' . $name . '" name="' . $name . '" ' . $attr . '>' . $o . '</select>' . (isset($err[$name]) ? '<em>' . e($err[$name]) . '</em>' : '') . '</label>';
}
function same(array $a): array { return array_combine($a, $a); }

// Charts, drawn on the server as SVG so there is no chart library to load
function donut(array $parts, string $mid, string $sub): string {
    $t = array_sum(array_column($parts, 1)) ?: 1; $r = 64; $c = 2 * M_PI * $r; $at = 0; $s = '<div class="donut"><svg viewBox="0 0 168 168" role="img" aria-label="' . e(implode(', ', array_map(fn($p) => "$p[0] " . pct($p[1] / $t), $parts))) . '"><circle cx="84" cy="84" r="64" class="track"/>';
    foreach ($parts as [$l, $v, $col]) { if ($v <= 0) continue; $w = $v / $t * $c; $g = $w > 6 && $w < $c - 6 ? 3 : 0; $s .= sprintf('<circle cx="84" cy="84" r="64" fill="none" stroke="%s" stroke-width="22" stroke-dasharray="%.2f %.2f" stroke-dashoffset="%.2f" transform="rotate(-90 84 84)" data-tip="%s"/>', $col, $w - $g, $c - $w + $g, -$at, e("$l: " . rm($v) . ', ' . pct($v / $t))); $at += $w; }
    $s .= '<text x="84" y="86" class="big">' . e($mid) . '</text><text x="84" y="106" class="sm">' . e($sub) . '</text></svg><ul>';
    foreach ($parts as [$l, $v, $col]) $s .= '<li><i style="background:' . $col . '"></i>' . e($l) . '<b>' . rm($v) . '</b></li>';
    return $s . '</ul></div>';
}
function columns(array $data, array $names, array $cols, callable $f, bool $stack = false): string {
    $max = max(0.0001, ...array_map(fn($d) => $stack ? array_sum($d[1]) : max($d[1]), $data)); $s = '<div class="key">'; foreach ($names as $i => $n) $s .= '<span><i style="background:' . $cols[$i] . '"></i>' . e($n) . '</span>'; $s .= '</div><div class="cols' . ($stack ? ' stack' : '') . '">';
    foreach ($data as [$l, $v]) { $s .= '<div><span class="bars">'; foreach ($v as $i => $x) $s .= '<i data-tip="' . e("$l, $names[$i]: " . $f($x)) . '" style="height:' . round($x / $max * 100, 2) . '%;background:' . $cols[$i] . '"></i>'; $s .= '</span><small>' . e($l) . '</small></div>'; }
    return $s . '</div><details class="data"><summary>Show the numbers</summary><table><tr><th>Period</th>' . implode('', array_map(fn($n) => '<th class="n">' . e($n) . '</th>', $names)) . '</tr>' . implode('', array_map(fn($d) => '<tr><td>' . e($d[0]) . '</td>' . implode('', array_map(fn($x) => '<td class="n">' . e($f($x)) . '</td>', $d[1])) . '</tr>', $data)) . '</table></details>';
}
function hbars(array $rows, ?float $max = null): string { $max ??= max(0.0001, ...array_column($rows, 1)); $s = ''; foreach ($rows as [$l, $v, $t, $sub, $c]) $s .= '<div class="hb"><span>' . e($l) . '<small>' . e($sub) . '</small></span><span class="tr"><i style="width:' . round(min(1, $v / $max) * 100, 2) . '%;background:' . $c . '"></i></span><b>' . e($t) . '</b></div>'; return $s; }
// Risk gauge: 0 is calm, 100 is serious
function gauge(int $score, float $watch, float $act): string {
    $pt = function (float $s, float $r) { $t = M_PI * (1 - $s / 100); return sprintf('%.1f %.1f', 110 + $r * cos($t), 108 - $r * sin($t)); }; $s = '<svg class="dial" viewBox="0 0 220 124" role="img" aria-label="Risk score ' . $score . ' out of 100">';
    foreach ([[0, $watch, 'var(--g)'], [$watch, $act, '#f5bd45'], [$act, 100, '#d9620f']] as [$a, $b, $c]) if ($b > $a) $s .= '<path d="M' . $pt($a, 88) . 'A88 88 0 0 1 ' . $pt($b, 88) . '" fill="none" stroke="' . $c . '" stroke-width="18"/>';
    return $s . '<path class="needle" d="M' . $pt($score, 74) . 'L' . $pt($score, 101) . '"/><text x="110" y="98" class="big">' . $score . '</text><text x="110" y="118" class="sm">Risk score</text></svg>';
}
// A month of 30 squares: how many days of pay go to pay later
function month_grid(float $days, float $more = 0, string $id = ''): string {
    $s = '<div class="mdays"' . ($id ? " id=\"$id\"" : '') . ' role="img" aria-label="' . number_format($days + $more, 1) . ' of 30 days of pay go to pay later">'; for ($i = 1; $i <= 30; $i++) $s .= '<i class="' . ($i <= round($days) ? 'used' : ($i <= round($days + $more) ? 'more' : '')) . '" style="--i:' . $i . '"></i>'; return $s . '</div>';
}
