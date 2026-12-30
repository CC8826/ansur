<?php
// Every analyst page starts here. The first visit of the day scores everyone.
require __DIR__ . '/../includes/core.php'; require __DIR__ . '/../includes/plans.php'; require __DIR__ . '/../includes/layout.php'; require __DIR__ . '/../includes/risk.php'; need('analyst', 'admin'); score_today();
