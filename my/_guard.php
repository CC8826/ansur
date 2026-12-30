<?php
// Every customer page starts here: signed in, a customer, and with their pay filled in.
require __DIR__ . '/../includes/core.php'; require __DIR__ . '/../includes/plans.php'; require __DIR__ . '/../includes/layout.php';
need('customer'); $c = customer(uid());
if ((float) $c['monthly_income'] <= 0 && basename($_SERVER['SCRIPT_NAME']) !== 'money.php') { flash('Tell us what comes in each month first, so the numbers mean something.', 'bad'); go('my/money.php'); }

// Tell them once when a wait is over
foreach (rows("SELECT wish_id, item FROM wishes WHERE customer_id = ? AND status = 'waiting' AND told = 0 AND wait_until <= NOW()", [uid()]) as $w) { q('UPDATE wishes SET told = 1 WHERE wish_id = ?', [$w['wish_id']]); notify(uid(), 'You slept on it', 'Do you still want “' . $w['item'] . '”?', 'my/wishes.php'); }
