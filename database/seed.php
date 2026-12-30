<?php
// Made-up people and plans. The same every time, but dated from today so it always looks current.
declare(strict_types=1);
const DEMO_PASS = 'Demo@1234';
function seed(): void {
    mt_srand(7); $hash = password_hash(DEMO_PASS, PASSWORD_DEFAULT); $today = date('Y-m-d'); $ago = fn(int $d) => date('Y-m-d', strtotime("-$d days"));
    $user = function (string $n, string $m, string $r) use ($hash): int { q('INSERT INTO users (full_name, email, password_hash, role, created_at) VALUES (?,?,?,?, NOW() - INTERVAL 260 DAY)', [$n, $m, $hash, $r]); return (int) db()->lastInsertId(); };
    $user('Farah Idris', 'admin@example.com', 'admin'); $staff = $user('Marcus Lee', 'analyst@example.com', 'analyst');
    foreach ([['Ansur PayLater', 1, 1.0], ['Shopee PayLater', 0, 1.5], ['TikTok PayLater', 0, 1.5], ['Grab PayLater', 0, 0], ['Atome', 0, 0]] as $p) q('INSERT INTO providers (name, is_own, monthly_fee) VALUES (?,?,?)', $p);
    $buyThings = ['Fashion' => ['Sneakers', 'Baju kurung', 'Jacket', 'Handbag', 'Jeans'], 'Gadgets' => ['Earbuds', 'Phone case and charger', 'Smart watch', 'Keyboard', 'Tablet'], 'Beauty' => ['Skincare set', 'Perfume', 'Hair dryer'], 'Home' => ['Air fryer', 'Bedsheets', 'Desk lamp', 'Office chair'], 'Food and groceries' => ['Weekly groceries', 'Food delivery'], 'Bills' => ['Phone bill', 'Electricity bill'], 'Travel' => ['Bus tickets', 'Weekend hotel'], 'Other' => ['Textbooks', 'Birthday gift']];
    $plan = function (int $c, int $prov, string $cat, string $item, float $amt, int $m, int $daysAgo) use ($ago): int { $b = $ago($daysAgo); return add_plan($c, $prov, $item, $cat, $amt, $m, (float) val('SELECT monthly_fee FROM providers WHERE provider_id = ?', [$prov]), $b, month_after($b, 1)); };
    // Pays every instalment that is due, $late days after its due date. Stops paying anything due in the last $stop days.
    $settle = function (int $c, callable $late, int $stop) use ($today): void {
        foreach (rows('SELECT i.* FROM instalments i JOIN plans p ON p.plan_id = i.plan_id WHERE p.customer_id = ? AND i.due_date <= ? ORDER BY i.due_date, i.instalment_id', [$c, $today]) as $i) {
            if ((strtotime($today) - strtotime($i['due_date'])) / 86400 <= $stop) continue; $on = date('Y-m-d', strtotime($i['due_date'] . ' ' . $late() . ' days')); if ($on <= $today) q('INSERT INTO payments (instalment_id, amount, method, paid_on) VALUES (?,?,?,?)', [$i['instalment_id'], $i['amount'], METHODS[mt_rand(0, 2)], $on]);
        }
    };
    $cust = function (int $id, float $inc, float $fix, float $lim, int $share): void { q('INSERT INTO customers (customer_id, monthly_income, fixed_costs, credit_limit, share_external) VALUES (?,?,?,?,?)', [$id, $inc, $fix, $lim, $share]); };

    // The demo customer: two shopping apps, buying before finishing
    $d = $user('Danish Hakimi', 'customer@example.com', 'customer'); $cust($d, 2400, 1350, 1200, 1); q("UPDATE customers SET treat_name = 'iced latte', treat_price = 13 WHERE customer_id = ?", [$d]);
    foreach ([[2, 'Gadgets', 'Smart watch', 389, 6, 128], [2, 'Fashion', 'Sneakers', 259, 3, 70], [3, 'Beauty', 'Perfume', 168, 3, 52], [2, 'Home', 'Air fryer', 299, 6, 40], [3, 'Fashion', 'Jacket', 189, 3, 24], [1, 'Gadgets', 'Earbuds', 219, 3, 20], [3, 'Food and groceries', 'Weekly groceries', 142, 1, 16], [2, 'Food and groceries', 'Food delivery', 86, 1, 9]] as $x) $plan($d, ...$x);
    $settle($d, fn() => mt_rand(0, 6), 5);

    // [name, how they behave]
    $people = ['Aina Sofea' => 'steady', 'Tan Wei Jun' => 'steady', 'Priya Menon' => 'stacker', 'Hakim Zulkifli' => 'late', 'Chloe Lim' => 'steady', 'Syafiq Rahman' => 'slipping', 'Kavin Raj' => 'steady', 'Nurul Huda' => 'basics', 'Jason Ooi' => 'steady', 'Izzati Kamal' => 'stacker', 'Daniel Fernandez' => 'steady', 'Siti Khadijah' => 'slipping', 'Lim Zhi Hao' => 'verylate', 'Amirul Fitri' => 'stacker', 'Meera Pillai' => 'steady', 'Farhan Yusof' => 'late', 'Grace Wong' => 'steady', 'Balqis Azhar' => 'steady', 'Ryan Chong' => 'recovering', 'Haziq Danial' => 'verylate', 'Shalini Kumar' => 'steady', 'Adam Iskandar' => 'recovering', 'Joanne Teh' => 'steady', 'Nabila Hanis' => 'basics', 'Suresh Nathan' => 'slipping', 'Alya Maisarah' => 'steady', 'Marcus Goh' => 'late', 'Wan Nadhirah' => 'steady', 'Elaine Yap' => 'recovering', 'Irfan Hafiz' => 'steady', 'Zara Aisyah' => 'steady'];
    $ids = []; $students = ['Tan Wei Jun', 'Priya Menon', 'Chloe Lim', 'Nurul Huda', 'Izzati Kamal', 'Meera Pillai', 'Balqis Azhar', 'Ryan Chong', 'Nabila Hanis', 'Alya Maisarah', 'Irfan Hafiz', 'Zara Aisyah'];
    foreach ($people as $name => $how) {
        $id = $user($name, strtolower(str_replace(' ', '.', $name)) . '@example.com', 'customer'); $ids[$name] = $id; $inc = mt_rand(17, 58) * 100; $uni = in_array($name, $students, true); if ($uni) $inc = 600 + (int) round($inc * .12, -1); $calm = $how === 'steady' || $how === 'recovering';
        $cust($id, $inc, round($inc * mt_rand(38, 58) / 1000) * 10, max($uni ? 200 : 400, round($inc * ($calm ? .5 : .4) / 100) * 100), $calm ? mt_rand(0, 1) : (mt_rand(1, 10) > 2 ? 1 : 0));
        if ($uni) q("UPDATE customers SET life = 'student', payday = 1 WHERE customer_id = ?", [$id]);
        $n = ['steady' => mt_rand(3, 5), 'recovering' => 7, 'stacker' => 12, 'slipping' => 8, 'late' => 9, 'verylate' => 8, 'basics' => 9][$how]; $own = 0;
        for ($k = 0; $k < $n; $k++) {
            $when = match ($how) { 'stacker' => $k < 6 ? mt_rand(2, 29) : mt_rand(30, 190), 'recovering' => mt_rand(95, 220), 'verylate' => mt_rand(60, 210), 'basics' => mt_rand(3, 110), default => mt_rand(6, 210) };
            $cats = $how === 'basics' ? ['Food and groceries', 'Bills', 'Food and groceries', 'Home'] : ['Fashion', 'Gadgets', 'Beauty', 'Home', 'Travel', 'Other', 'Fashion']; $cat = $cats[mt_rand(0, count($cats) - 1)]; $amt = $cat === 'Food and groceries' || $cat === 'Bills' ? mt_rand($uni ? 15 : 45, $uni ? 60 : 190) : mt_rand((int) ($inc * .03), (int) ($inc * ($calm ? .11 : .15)));
            $prov = $calm ? [1, 1, 2, 4][mt_rand(0, 3)] : mt_rand(1, 5); if ($prov === 1) { $own += $amt; if ($own > $inc * .38) $prov = 2; }
            $plan($id, $prov, $cat, $buyThings[$cat][mt_rand(0, count($buyThings[$cat]) - 1)], $amt, $cat === 'Food and groceries' || $cat === 'Bills' ? 1 : [3, 3, 6, 6, 12][mt_rand(0, 4)], $when);
        }
        [$late, $stop] = match ($how) { 'late' => [fn() => mt_rand(0, 14), mt_rand(8, 24)], 'verylate' => [fn() => mt_rand(3, 20), mt_rand(38, 70)], 'slipping' => [fn() => mt_rand(-2, 13), 0], 'recovering' => [fn() => mt_rand(-3, 2), 0], 'stacker' => [fn() => mt_rand(-3, 5), 0], 'basics' => [fn() => mt_rand(-1, 8), 3], default => [fn() => -mt_rand(0, 4), -1] };
        $settle($id, $late, $stop);
    }
    // The student demo: small plans on five apps, and three things she is sleeping on
    $s = $user('Adlina Rosli', 'student@example.com', 'customer'); $cust($s, 900, 480, 250, 1); q("UPDATE customers SET life = 'student', payday = 1, treat_name = 'nasi lemak ayam', treat_price = 9 WHERE customer_id = ?", [$s]);
    foreach ([[2, 'Fashion', 'Hoodie', 82, 3, 25], [3, 'Gadgets', 'Earbuds', 89, 3, 18], [3, 'Beauty', 'Skincare set', 71, 3, 50], [2, 'Other', 'Textbooks', 104, 3, 44], [5, 'Travel', 'Concert ticket', 158, 3, 12], [1, 'Home', 'Desk lamp', 44, 3, 70], [4, 'Food and groceries', 'Food delivery', 45, 1, 6]] as $x) $plan($s, ...$x); $settle($s, fn() => -1, -1);
    $wish = fn(int $c, string $i, string $cat, float $a, string $st, int $h, int $made) => q('INSERT INTO wishes (customer_id, item, category, amount, months, status, wait_until, told, decided_at, created_at) VALUES (?,?,?,?,3,?, NOW() + INTERVAL ? HOUR, 1, IF(? = \'waiting\', NULL, NOW() - INTERVAL ? DAY), NOW() - INTERVAL ? DAY)', [$c, $i, $cat, $a, $st, $h, $st, max(0, $made - 1), $made]);
    foreach ([[$s, 'Mechanical keyboard', 'Gadgets', 189, 'waiting', 14, 0], [$s, 'New tote bag', 'Fashion', 59, 'waiting', -5, 1], [$s, 'Limited edition sneakers', 'Fashion', 349, 'skipped', -400, 18], [$s, 'Ring light', 'Gadgets', 65, 'skipped', -700, 30], [$d, 'Gaming chair', 'Home', 599, 'skipped', -300, 14], [$d, 'New phone', 'Gadgets', 1899, 'waiting', 20, 0]] as $x) $wish(...$x);
    // Past weeks are scored from the payments above, then today
    for ($w = 11; $w >= 1; $w--) score(null, $ago($w * 7));
    // What the analyst already did for some people
    $act = function (string $n, string $kind, string $detail, int $days) use ($ids, $staff, $ago): void { $s = row('SELECT score, overdue FROM risk_scores WHERE customer_id = ? AND scored_on <= ? ORDER BY scored_on DESC LIMIT 1', [$ids[$n], $ago($days)]) ?? ['score' => 0, 'overdue' => 0]; q('INSERT INTO actions (customer_id, staff_id, kind, detail, score_then, overdue_then, created_at) VALUES (?,?,?,?,?,?, NOW() - INTERVAL ? DAY)', [$ids[$n], $staff, $kind, $detail, $s['score'], $s['overdue'], $days]); };
    foreach ([['Elaine Yap', 'remind', 'Friendly reminder about one payment', 77], ['Ryan Chong', 'remind', 'Reminder and a link to My money', 70], ['Suresh Nathan', 'limit', 'Limit lowered to match his pay', 63], ['Marcus Goh', 'remind', 'Reminder sent', 56], ['Izzati Kamal', 'remind', 'Reminder a few days before her allowance', 49], ['Hakim Zulkifli', 'remind', 'Reminder sent', 42], ['Syafiq Rahman', 'remind', 'Reminder sent', 35], ['Lim Zhi Hao', 'remind', 'Second reminder, no reply', 28], ['Haziq Danial', 'note', 'Called. Changed jobs and waiting for his first pay.', 20]] as $a) $act(...$a);
    q("UPDATE customers SET limit_state = 'paused' WHERE customer_id = ?", [$ids['Lim Zhi Hao']]); $act('Lim Zhi Hao', 'pause', 'New purchases paused until the late payments are cleared', 14);
    score();
    notify($d, 'Welcome to Ansur', 'Add every pay later plan you have, so you can see the real total.', 'my/plans.php');
}
