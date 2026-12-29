<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

/** Renders one list cell of a back-office Resource. Returns safe HTML. */
class Cell
{
    public static function render(Model $row, array $col): string
    {
        $key = $col['key'];
        $type = $col['type'] ?? 'text';
        $v = $key === 'commission' ? null : data_get($row, $key);

        switch ($type) {
            case 'money':
                return e(money((int) $v));
            case 'bool':
                return $v ? '<span class="chip chip-ok">Yes</span>' : '<span class="chip chip-off">No</span>';
            case 'badge':
                return $v === null || $v === '' ? '' : '<span class="chip">'.e(str_replace('_', ' ', ucfirst((string) $v))).'</span>';
            case 'color':
                return '<span class="swatch" style="background:'.e((string) $v).'"></span> <span class="muted">'.e((string) $v).'</span>';
            case 'percent':
                return $v === null ? '<span class="muted">default</span>' : e(rtrim(rtrim(number_format((float) $v, 2), '0'), '.')).'%';
            case 'role':
                return e(\App\Models\Role::find_((string) $v)?->name ?? (string) $v);
            case 'stock':
                $low = method_exists($row, 'isLow') && $row->isLow();

                return e(rtrim(rtrim(number_format((float) $v, 3), '0'), '.').' '.($row->unit ?? '')).($low ? ' <span class="chip chip-warn">Low</span>' : '');
            case 'status':
                $cls = ['approved' => 'chip-ok', 'pending' => 'chip-warn', 'rejected' => 'chip-bad'][$v] ?? '';

                return '<span class="chip '.$cls.'">'.e(ucfirst((string) $v)).'</span>';
            case 'date':
                return $v ? e(\Carbon\Carbon::parse($v)->format('d M Y')) : '<span class="muted">-</span>';
            case 'commission':
                if (! $row->commission_type) {
                    return '<span class="muted">default</span>';
                }

                return $row->commission_type === 'percent' ? e(rtrim(rtrim(number_format((float) $row->commission_value, 2), '0'), '.')).'%' : e(money((int) round($row->commission_value * 100))).' each';
            default:
                return e((string) ($v ?? ''));
        }
    }
}
