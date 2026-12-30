<?php
// Words and pictures for the risk side, and the actions an analyst can take
declare(strict_types=1);
const ACTIONS = ['remind' => 'Reminder', 'limit' => 'Changed the limit', 'pause' => 'Paused purchases', 'reopen' => 'Reopened purchases', 'offer' => 'Offered a payment plan', 'note' => 'Note'];
function hits(int $score): array { return rows('SELECT h.*, r.name, r.reason, r.unit, r.serious_at FROM risk_hits h JOIN risk_rules r ON r.code = h.code WHERE h.score_id = ? ORDER BY h.points DESC, r.sort_order', [$score]); }
function amount_of(array $h): string { $v = number_format((float) $h['value'], 0); return str_starts_with($h['unit'], '%') ? $v . $h['unit'] : $v . ' ' . $h['unit']; }
function act(int $customer, string $kind, string $detail, ?int $plan = null, ?int $months = null): void {
    $s = latest_score($customer) ?? ['score' => 0, 'overdue' => 0]; q('INSERT INTO actions (customer_id, staff_id, kind, detail, score_then, overdue_then, plan_id, offer_months, offer_state) VALUES (?,?,?,?,?,?,?,?,?)', [$customer, uid(), $kind, mb_substr($detail, 0, 255), $s['score'], $s['overdue'], $plan, $months, $kind === 'offer' ? 'open' : null]);
    audit($kind, 'customer', $customer, $detail);
}
// The score over time, with the two bands drawn behind it
function score_line(array $h, float $watch, float $act): string {
    if (count($h) < 2) return '<p class="mut">The line appears after a second day of scores.</p>'; $w = 600; $y = fn($s) => 130 - $s * 1.2; $t0 = strtotime($h[0]['scored_on']); $t1 = max($t0 + 1, strtotime(end($h)['scored_on'])); $x = fn($d) => 8 + (strtotime($d) - $t0) / ($t1 - $t0) * ($w - 16);
    $s = '<svg class="spark" viewBox="0 0 600 140" preserveAspectRatio="none" role="img" aria-label="Risk score from ' . $h[0]['score'] . ' to ' . end($h)['score'] . '"><rect width="600" height="' . ($y($act) - 10) . '" y="10" fill="#d9620f" opacity=".13"/><rect width="600" height="' . ($y($watch) - $y($act)) . '" y="' . $y($act) . '" fill="#f5bd45" opacity=".15"/>';
    $s .= '<polyline fill="none" stroke="var(--btn)" stroke-width="3.500" stroke-linejoin="round" vector-effect="non-scaling-stroke" points="' . implode(' ', array_map(fn($r) => sprintf('%.1f,%.1f', $x($r['scored_on']), $y($r['score'])), $h)) . '"/>'; foreach ($h as $r) $s .= sprintf('<rect x="%.1f" y="0" width="%.1f" height="140" fill="transparent" data-tip="%s"/>', $x($r['scored_on']) - 14, 28, e(day($r['scored_on']) . ': ' . $r['score']));
    return $s . '</svg><p class="row between sm mut" style="margin:6px 0 0;max-width:none"><span>' . day($h[0]['scored_on']) . '</span><span>Red is “act now”, yellow is “watch”</span><span>Today</span></p>';
}
