<?php
// Everything about plans, payments and what a customer can carry. Pages only show what these functions work out.
declare(strict_types=1);
const CATEGORIES = ['Fashion', 'Gadgets', 'Beauty', 'Home', 'Food and groceries', 'Bills', 'Travel', 'Other'];
const METHODS = ['FPX online banking', 'E-wallet', 'Debit card'];

function setting(string $k): float { static $s; $s ??= array_column(rows('SELECT setting_key, setting_value FROM settings'), 'setting_value', 'setting_key'); return (float) $s[$k]; }
function own_provider(): array { return row('SELECT * FROM providers WHERE is_own = 1 LIMIT 1'); }

// 31 January plus one month is 28 February, not 3 March
function month_after(string $date, int $n): string {
    $d = new DateTimeImmutable($date); $first = $d->modify('first day of this month')->modify("$n month"); return $first->format('Y-m-') . sprintf('%02d', min((int) $d->format('j'), (int) $first->format('t')));
}

// Splits a purchase into monthly instalments. Works in sen so nothing is lost to rounding: the last one takes the difference.
function split_up(float $amount, int $months, float $fee, string $firstDue): array {
    $total = (int) round($amount * (1 + $fee * $months / 100) * 100); $each = intdiv($total, $months); $out = [];
    for ($i = 1; $i <= $months; $i++) $out[] = ['seq' => $i, 'due' => month_after($firstDue, $i - 1), 'amount' => ($i === $months ? $total - $each * ($months - 1) : $each) / 100];
    return $out;
}

// Saves a plan and its instalments. Call inside tx().
function add_plan(int $customer, int $provider, string $item, string $category, float $amount, int $months, float $fee, string $bought, string $firstDue, ?int $replaces = null): int {
    q('INSERT INTO plans (customer_id, provider_id, item, category, amount, months, monthly_fee, bought_on, replaces_plan_id) VALUES (?,?,?,?,?,?,?,?,?)', [$customer, $provider, $item, $category, $amount, $months, $fee, $bought, $replaces]); $id = (int) db()->lastInsertId();
    foreach (split_up($amount, $months, $fee, $firstDue) as $s) q('INSERT INTO instalments (plan_id, seq, due_date, amount) VALUES (?,?,?,?)', [$id, $s['seq'], $s['due'], $s['amount']]);
    return $id;
}

// The row is locked first, so pressing Pay twice can't pay twice. The database trigger updates the instalment.
function pay(int $instalment, float $amount, string $method): void {
    $i = row('SELECT i.*, p.status FROM instalments i JOIN plans p ON p.plan_id = i.plan_id WHERE i.instalment_id = ? FOR UPDATE', [$instalment]);
    if (!$i || $i['status'] === 'replaced') throw new DomainException('That payment is no longer open.');
    $left = round($i['amount'] - $i['paid'], 2); $amount = round($amount, 2);
    if ($left <= 0) throw new DomainException('That one is already paid.');
    if (!is_finite($amount) || $amount < .01 || $amount > $left) throw new DomainException('Enter an amount up to ' . rm($left, 2) . '.');
    if (!in_array($method, METHODS, true)) throw new DomainException('Choose how you paid.');
    q('INSERT INTO payments (instalment_id, amount, method, paid_on) VALUES (?,?,?,CURDATE())', [$instalment, $amount, $method]);
}

function customer(int $id): ?array { return row('SELECT c.*, u.full_name, u.email, u.is_active FROM customers c JOIN users u ON u.user_id = c.customer_id WHERE c.customer_id = ?', [$id]); }
function position(int $id): array { return row('SELECT * FROM v_position WHERE customer_id = ?', [$id]); }

// What is due in each of the next months. Anything already late counts in the first one.
function month_loads(int $customer, array $extra = [], int $n = 6): array {
    $out = []; for ($i = 0; $i < $n; $i++) $out[date('Y-m', strtotime(month_after(date('Y-m-01'), $i)))] = ['now' => 0.0, 'new' => 0.0];
    $first = array_key_first($out);
    foreach (rows('SELECT due_date, SUM(left_to_pay) AS s FROM v_instalments WHERE customer_id = ? AND left_to_pay > 0 GROUP BY due_date', [$customer]) as $r) { $m = max($first, substr($r['due_date'], 0, 7)); if (isset($out[$m])) $out[$m]['now'] += (float) $r['s']; }
    foreach ($extra as $e) { $m = substr($e['due'], 0, 7); if (isset($out[$m])) $out[$m]['new'] += $e['amount']; }
    return $out;
}

// Can they carry it? Looks at the worst month ahead, not the average.
function carry(array $c, array $loads): array {
    $income = (float) $c['monthly_income']; $worst = 0.0; $when = array_key_first($loads); foreach ($loads as $m => $l) if ($l['now'] + $l['new'] > $worst) { $worst = $l['now'] + $l['new']; $when = $m; }
    $share = $income > 0 ? $worst / $income * 100 : 0; $spare = $income - (float) $c['fixed_costs'] - $worst; $kind = $share >= setting('heavy_at') || $spare < 0 ? 'bad' : ($share >= setting('tight_at') ? 'mid' : 'ok');
    return ['worst' => $worst, 'when' => $when, 'share' => $share, 'spare' => $spare, 'kind' => $kind, 'word' => ['ok' => 'You can carry this', 'mid' => 'This is tight', 'bad' => 'This is too much'][$kind]];
}

// Buying with our own pay later. The customer row is locked, so two purchases at once can't both use the last of the limit.
function buy(int $customer, string $item, string $category, float $amount, int $months): int {
    $c = row('SELECT * FROM customers WHERE customer_id = ? FOR UPDATE', [$customer]); $own = own_provider(); $amount = round($amount, 2);
    if ($c['limit_state'] === 'paused') throw new DomainException('New purchases are paused on your account. Finish what is late first.');
    $free = round($c['credit_limit'] - (float) val('SELECT owed_own FROM v_position WHERE customer_id = ?', [$customer]), 2); $total = round($amount * (1 + $own['monthly_fee'] * $months / 100), 2);
    if ($total > $free) throw new DomainException('That needs ' . rm($total, 2) . ' and you have ' . rm(max(0, $free), 2) . ' of your limit left.');
    return add_plan($customer, (int) $own['provider_id'], $item, $category, $amount, $months, (float) $own['monthly_fee'], date('Y-m-d'), month_after(date('Y-m-d'), 1));
}
function check_purchase(string $item, string $category, float $amount, int $months): array {
    $e = []; if (mb_strlen($item) < 2 || mb_strlen($item) > 120) $e['item'] = 'Say what it is.'; if (!in_array($category, CATEGORIES, true)) $e['category'] = 'Choose one.'; if (!is_finite($amount) || $amount < 1 || $amount > 50000) $e['amount'] = 'Enter a price from RM1 to RM50,000.'; if ($months < 1 || $months > 36) $e['months'] = 'Use 1 to 36 months.'; return $e;
}

// A payment plan: what is left on the old plan is spread over more months, with no fee
function accept_offer(int $action, int $customer): void {
    $a = row("SELECT * FROM actions WHERE action_id = ? AND customer_id = ? AND kind = 'offer' FOR UPDATE", [$action, $customer]); if (!$a || $a['offer_state'] !== 'open' || !$a['plan_id']) throw new DomainException('That offer is no longer open.');
    $p = row('SELECT * FROM plans WHERE plan_id = ? FOR UPDATE', [$a['plan_id']]); $left = (float) val('SELECT SUM(amount - paid) FROM instalments WHERE plan_id = ?', [$p['plan_id']]); if ($p['status'] !== 'active' || $left <= 0) throw new DomainException('That plan is already finished.');
    q("UPDATE plans SET status = 'replaced', closed_on = CURDATE() WHERE plan_id = ?", [$p['plan_id']]);
    add_plan($customer, (int) $p['provider_id'], $p['item'] . ' (new plan)', $p['category'], $left, (int) $a['offer_months'], 0, date('Y-m-d'), month_after(date('Y-m-d'), 1), (int) $p['plan_id']);
    q("UPDATE actions SET offer_state = 'accepted' WHERE action_id = ?", [$action]);
}

// Risk scores. The rules and the maths are in the stored procedure sp_score.
function score(?int $customer = null, ?string $day = null): void { $s = q('CALL sp_score(?, ?)', [$day ?? date('Y-m-d'), $customer]); $s->closeCursor(); }
function score_today(): void { if (!val('SELECT 1 FROM risk_scores WHERE scored_on = CURDATE() LIMIT 1') || (int) val('SELECT COUNT(*) FROM risk_scores WHERE scored_on = CURDATE()') < (int) val('SELECT COUNT(*) FROM customers')) score(); }   // the first visit of the day scores everyone, so no scheduled job is needed
function latest_score(int $customer): ?array { return row('SELECT * FROM risk_scores WHERE customer_id = ? ORDER BY scored_on DESC LIMIT 1', [$customer]); }

// Students and working people get their own words
const LIVES = ['student' => ['who' => 'Student', 'pay' => 'your month’s money', 'day' => 'Money day', 'income' => 'Money you get each month (RM)', 'help' => 'Allowance and part-time pay, plus PTPTN divided by the months it must last.'],
    'working' => ['who' => 'Working', 'pay' => 'your pay', 'day' => 'Payday', 'income' => 'Take-home pay each month (RM)', 'help' => 'After EPF and tax. Side income counts too.']];
function word(array $c, string $k): string { return LIVES[$c['life']][$k]; }
// The next time money comes in. The 31st becomes the last day of a short month.
function next_payday(int $day, ?string $today = null): string {
    $t = new DateTimeImmutable($today ?? date('Y-m-d')); $in = fn($m) => $m->format('Y-m-') . sprintf('%02d', min($day, (int) $m->format('t'))); $d = $in($t); return $d >= $t->format('Y-m-d') ? $d : $in($t->modify('first day of next month'));
}
function days_to(string $date): int { return (int) round((strtotime($date) - strtotime(date('Y-m-d'))) / 86400); }
// What is left for one day, after bills and the pay later due in the next 30 days
function per_day(array $c, float $due30): float { return ($c['monthly_income'] - $c['fixed_costs'] - $due30) / 30; }
// How many payments in a row were on time, newest first
function streak(int $customer): int {
    $n = 0; foreach (rows('SELECT i.due_date, i.amount - i.paid AS owing, (SELECT MAX(y.paid_on) FROM payments y WHERE y.instalment_id = i.instalment_id) AS last_paid FROM instalments i JOIN plans p ON p.plan_id = i.plan_id WHERE p.customer_id = ? AND i.due_date < CURDATE() ORDER BY i.due_date DESC, i.instalment_id DESC', [$customer]) as $r) { if ($r['owing'] > 0 || $r['last_paid'] > $r['due_date']) break; $n++; } return $n;
}
function treats(array $c, float $amount): string { return number_format(max(1, round($amount / $c['treat_price']))) . ' × ' . $c['treat_name']; }
function wait_for(int $seconds): string { return $seconds >= 86400 ? plural((int) ceil($seconds / 86400), 'day') : ($seconds >= 3600 ? plural((int) ceil($seconds / 3600), 'hour') : plural(max(1, (int) ceil($seconds / 60)), 'minute')); }
