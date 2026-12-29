<?php

namespace App\Services;

use App\Models\Commission;
use App\Models\FeedbackItem;
use App\Models\OrderItem;
use App\Models\Staff;
use Carbon\Carbon;

/** Who is earning most today, this week, this month. Earnings are commission, tips and service-charge shares (refunds already taken off). */
class LeaderboardService
{
    public static function range(string $period, ?Carbon $ref = null): array
    {
        $ref ??= now();

        return match ($period) {
            'week' => [$ref->copy()->startOfWeek(), $ref->copy()->endOfDay()],
            'month' => [$ref->copy()->startOfMonth(), $ref->copy()->endOfDay()],
            'last_month' => [$ref->copy()->subMonthNoOverflow()->startOfMonth(), $ref->copy()->subMonthNoOverflow()->endOfMonth()],
            default => [$ref->copy()->startOfDay(), $ref->copy()->endOfDay()],
        };
    }

    /** @return array<int,array<string,mixed>> sorted best first, with rank 1..n */
    public function rank(string $period, string $metric = 'earned', bool $showMoney = true, ?Carbon $ref = null): array
    {
        [$from, $to] = self::range($period, $ref);
        $earned = Commission::whereBetween('earned_at', [$from, $to])->selectRaw('staff_id, sum(amount_cents) c')->groupBy('staff_id')->pluck('c', 'staff_id');
        $tips = Commission::where('kind', 'tip')->whereBetween('earned_at', [$from, $to])->selectRaw('staff_id, sum(amount_cents) c')->groupBy('staff_id')->pluck('c', 'staff_id');
        $lines = OrderItem::whereNotNull('staff_id')->whereHas('order', fn ($q) => $q->where('status', 'paid')->whereBetween('closed_at', [$from, $to]))->get(['staff_id', 'type', 'qty', 'line_cents'])->groupBy('staff_id');
        $ratings = FeedbackItem::where('kind', 'staff')->whereHas('feedback', fn ($q) => $q->whereBetween('submitted_at', [$from, $to]))->selectRaw('staff_id, avg(rating) a, count(*) n')->groupBy('staff_id')->get()->keyBy('staff_id');

        $rows = [];
        foreach (Staff::where('active', true)->get() as $s) {
            $l = $lines[$s->id] ?? collect();
            $e = (int) ($earned[$s->id] ?? 0);
            $sales = (int) $l->sum('line_cents');
            if (! $s->is_therapist && $e === 0 && $sales === 0) {
                continue;
            }
            $rows[] = [
                'id' => $s->id, 'name' => $s->name, 'color' => $s->color, 'title' => $s->job_title, 'earned' => $e, 'sales' => $sales, 'tips' => (int) ($tips[$s->id] ?? 0),
                'treatments' => (int) $l->where('type', 'service')->sum('qty'), 'rating' => isset($ratings[$s->id]) ? round((float) $ratings[$s->id]->a, 2) : null, 'ratings' => (int) ($ratings[$s->id]->n ?? 0),
            ];
        }
        $key = in_array($metric, ['earned', 'sales', 'treatments', 'tips', 'rating'], true) ? $metric : 'earned';
        usort($rows, fn ($a, $b) => ($b[$key] ?? 0) <=> ($a[$key] ?? 0) ?: $b['treatments'] <=> $a['treatments']);
        $top = max(1, (float) ($rows[0][$key] ?? 1));
        foreach ($rows as $i => &$r) {
            $r['rank'] = $i + 1;
            $r['pct'] = $key === 'rating' ? round(($r['rating'] ?? 0) * 20) : (int) round(($r[$key] ?? 0) * 100 / $top);
            if (! $showMoney) {
                $r['earned'] = $r['sales'] = $r['tips'] = null;
            }
        }

        return ['period' => $period, 'metric' => $key, 'from' => $from->toDateString(), 'to' => $to->toDateString(), 'rows' => $rows, 'show_money' => $showMoney];
    }

    public function showMoneyFor(?Staff $viewer): bool
    {
        return (bool) setting('leaderboard_show_earnings', true) || (bool) $viewer?->hasPerm('reports.finance');
    }
}
