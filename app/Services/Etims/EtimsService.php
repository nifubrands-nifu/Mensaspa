<?php

namespace App\Services\Etims;

use App\Integrations\IntegrationManager;
use App\Jobs\SubmitEtimsInvoice;
use App\Models\EtimsCode;
use App\Models\EtimsInvoice;
use App\Models\Order;
use App\Models\Product;
use App\Models\Refund;
use App\Models\Service;
use App\Services\AuditLogger;
use App\Services\TotalsService;
use Illuminate\Support\Facades\DB;

/**
 * KRA eTIMS (OSCU, online mode). Items are registered once; every paid sale becomes a numbered invoice that is signed by KRA,
 * and a full refund becomes a credit note. Amounts are VAT-inclusive; tax is worked out per tax type the way KRA expects.
 *
 * Written from KRA's published OSCU specification. It MUST be exercised against KRA's sandbox and certified before you rely on it.
 */
class EtimsService
{
    private const RATES = ['A' => 0.0, 'B' => 16.0, 'C' => 0.0, 'D' => 0.0, 'E' => 8.0];

    public function __construct(private EtimsClient $client, private IntegrationManager $int, private TotalsService $totals) {}

    public function enabled(): bool
    {
        return $this->int->enabled('etims') && ! empty($this->client->settings()['cmc_key']);
    }

    private function cfg(string $k, mixed $d = null): mixed
    {
        $v = $this->client->settings()[$k] ?? null;

        return $v === null || $v === '' ? $d : $v;
    }

    private function saveCfg(array $patch): void
    {
        $row = $this->int->row('etims');
        $row->saveSettings(array_merge($row->settings(), $patch));
        $row->save();
    }

    // ------------------------------------------------------------------------------------------ setup
    public function test(): array
    {
        if (! $this->cfg('tin') || ! $this->cfg('dvc_srl_no')) {
            return ['ok' => false, 'message' => 'Enter the KRA PIN, branch ID and device serial number first.'];
        }
        if (! $this->cfg('cmc_key')) {
            return ['ok' => false, 'message' => 'Not initialised yet: press "Initialise device" to get the communication key from KRA.'];
        }
        $r = $this->client->call('selectCodeList', ['lastReqDt' => '20240101000000']);

        return ['ok' => $r['ok'] || $r['code'] === '001', 'message' => $r['ok'] || $r['code'] === '001' ? 'Connected to KRA ('.($this->client->live() ? 'live' : 'sandbox').').' : 'KRA answered '.$r['code'].': '.$r['msg']];
    }

    /** First-time device handshake: KRA returns the communication key and the control unit identifiers. */
    public function initialize(): array
    {
        $r = $this->client->call('selectInitOsdcInfo', ['dvcSrlNo' => (string) $this->cfg('dvc_srl_no')], false);
        if (! $r['ok'] || ! is_array($r['data'])) {
            return ['ok' => false, 'message' => 'KRA answered '.$r['code'].': '.$r['msg']];
        }
        $d = $r['data'];
        $this->saveCfg(array_filter([
            'cmc_key' => $d['cmcKey'] ?? null, 'sdc_id' => $d['sdcId'] ?? null, 'mrc_no' => $d['mrcNo'] ?? null, 'taxpayer_name' => $d['taxprNm'] ?? null,
            'last_sale_invc_no' => $d['lastSaleInvcNo'] ?? ($d['lastSaleRcptNo'] ?? null),
        ], fn ($v) => $v !== null));
        AuditLogger::log('etims_initialised', null, ['sdc' => $d['sdcId'] ?? null]);

        return ['ok' => true, 'message' => 'Device initialised. Control unit '.($d['sdcId'] ?? '?').'.'];
    }

    /** Download KRA's code lists (item classification, units, tax types...) so you can pick valid codes. */
    public function syncCodes(): array
    {
        $n = 0;
        $r = $this->client->call('selectCodeList', ['lastReqDt' => '20180101000000']);
        if ($r['ok'] && is_array($r['data'])) {
            foreach ((array) ($r['data']['clsList'] ?? []) as $cls) {
                foreach ((array) ($cls['dtlList'] ?? []) as $d) {
                    EtimsCode::updateOrCreate(['kind' => (string) $cls['cdCls'], 'code' => (string) $d['cd']], ['name' => (string) ($d['cdNm'] ?? ''), 'extra' => (string) ($cls['cdClsNm'] ?? '')]);
                    $n++;
                }
            }
        } elseif (! $r['ok'] && $r['code'] !== '001') {
            return ['ok' => false, 'message' => 'KRA answered '.$r['code'].': '.$r['msg']];
        }
        $r2 = $this->client->call('selectItemClsList', ['lastReqDt' => '20180101000000']);
        if ($r2['ok'] && is_array($r2['data'])) {
            foreach ((array) ($r2['data']['itemClsList'] ?? []) as $c) {
                EtimsCode::updateOrCreate(['kind' => 'item_class', 'code' => (string) $c['itemClsCd']], ['name' => (string) ($c['itemClsNm'] ?? ''), 'extra' => (string) ($c['taxTyCd'] ?? '')]);
                $n++;
            }
        }

        return ['ok' => true, 'message' => $n.' codes saved.'];
    }

    // ------------------------------------------------------------------------------------------ items
    public function itemCode(Service|Product $m): string
    {
        $type = $m instanceof Service ? '3' : '2';

        return $m->etims_item_code ?: 'KE'.$type.($m->etims_pkg_unit ?: 'NT').($m->etims_qty_unit ?: 'U').str_pad((string) $m->id, 7, '0', STR_PAD_LEFT);
    }

    public function registerItem(Service|Product $m): array
    {
        $class = $m->etims_class_code ?: $this->cfg('default_class_code');
        if (! $class) {
            return $this->itemFail($m, 'Choose a classification code first.');
        }
        $code = $this->itemCode($m);
        $price = (int) $m->price_cents / 100;
        $r = $this->client->call('saveItem', [
            'itemCd' => $code, 'itemClsCd' => $class, 'itemTyCd' => $m instanceof Service ? '3' : '2', 'itemNm' => mb_substr($m->name, 0, 200), 'itemStdNm' => null, 'orgnNatCd' => 'KE',
            'pkgUnitCd' => $m->etims_pkg_unit ?: 'NT', 'qtyUnitCd' => $m->etims_qty_unit ?: 'U', 'taxTyCd' => $m->etims_tax_code ?: 'B', 'btchNo' => null, 'bcd' => $m instanceof Product ? $m->barcode : null,
            'dftPrc' => $price, 'grpPrcL1' => $price, 'grpPrcL2' => $price, 'grpPrcL3' => $price, 'grpPrcL4' => $price, 'grpPrcL5' => null, 'addInfo' => null, 'sftyQty' => null, 'isrcAplcbYn' => 'N', 'useYn' => 'Y',
            'regrNm' => 'MensaSpa', 'regrId' => 'MensaSpa', 'modrNm' => 'MensaSpa', 'modrId' => 'MensaSpa',
        ]);
        if ($r['ok']) {
            $m->forceFill(['etims_item_code' => $code, 'etims_class_code' => $class, 'etims_registered_at' => now(), 'etims_error' => null])->save();

            return ['ok' => true, 'message' => $m->name.' registered as '.$code.'.'];
        }

        return $this->itemFail($m, 'KRA answered '.$r['code'].': '.$r['msg']);
    }

    private function itemFail(Service|Product $m, string $msg): array
    {
        $m->forceFill(['etims_error' => mb_substr($msg, 0, 240)])->save();

        return ['ok' => false, 'message' => $m->name.': '.$msg];
    }

    // ------------------------------------------------------------------------------------------ invoices
    /** A paid sale: create the numbered invoice and send it. */
    public function enqueue(Order $order): ?EtimsInvoice
    {
        if (! $this->enabled() || $this->cfg('auto_submit', 'yes') === 'no' || ($order->etims_mode ?? 'non_fiscal') !== 'fiscal') {
            return null;
        }
        if (EtimsInvoice::where('order_id', $order->id)->where('type', 'S')->exists()) {
            return null;
        }
        $inv = $this->newInvoice($order, 'S', null);
        SubmitEtimsInvoice::dispatch($inv->id)->afterCommit();

        return $inv;
    }

    /** A fully refunded sale: a credit note that points at the original invoice. */
    public function creditNote(Order $order, Refund $refund): ?EtimsInvoice
    {
        if (! $this->enabled()) {
            return null;
        }
        $orig = EtimsInvoice::where('order_id', $order->id)->where('type', 'S')->where('status', 'sent')->first();
        if (! $orig || EtimsInvoice::where('order_id', $order->id)->where('type', 'R')->exists()) {
            return null;
        }
        $paid = (int) $order->payments()->where('status', 'succeeded')->sum('amount_cents');
        $refunded = (int) $order->refunds()->sum('amount_cents');
        if ($refunded < $paid) {
            AuditLogger::log('etims_partial_refund_not_credited', $order, ['refunded' => $refunded, 'paid' => $paid]);

            return null;   // partial refunds need a manual credit note for the right lines
        }
        $inv = $this->newInvoice($order, 'R', $orig->invc_no, $refund->reason);
        SubmitEtimsInvoice::dispatch($inv->id)->afterCommit();

        return $inv;
    }

    private function newInvoice(Order $order, string $type, ?int $orig, ?string $reason = null): EtimsInvoice
    {
        return DB::transaction(function () use ($order, $type, $orig, $reason) {
            $next = max((int) EtimsInvoice::lockForUpdate()->max('invc_no'), (int) $this->cfg('last_sale_invc_no', 0)) + 1;
            $inv = EtimsInvoice::create(['order_id' => $order->id, 'invc_no' => $next, 'org_invc_no' => $orig, 'type' => $type, 'status' => 'pending']);
            $inv->update(['request' => $this->payload($order->fresh(['items', 'customer', 'payments', 'cashier']), $inv, $reason)]);

            return $inv;
        });
    }

    private function rateFor(string $code): float
    {
        return $code === 'B' ? (float) setting('tax_rate', 16) : (self::RATES[$code] ?? 0.0);
    }

    private function payCode(Order $o): string
    {
        $top = $o->payments->where('status', 'succeeded')->sortByDesc('amount_cents')->first()?->provider;

        return match ($top) {'cash' => '01', 'card', 'pesapal' => '05', 'mpesa', 'airtel' => '06', default => '07'};
    }

    public function payload(Order $o, EtimsInvoice $inv, ?string $reason = null): array
    {
        $nets = $this->totals->lineNets($o);
        $taxOn = (bool) setting('tax_enabled');
        $inclusive = (bool) setting('tax_inclusive');
        $lines = [];
        foreach ($o->items as $it) {
            $m = $it->type === 'service' ? Service::withTrashed()->find($it->service_id) : Product::withTrashed()->find($it->product_id);
            if ($m && ! (bool) ($m->etims_enabled ?? true)) { continue; }
            $code = (! $taxOn || $it->tax_exempt) ? 'A' : ($m?->etims_tax_code ?: 'B');
            $rate = $this->rateFor($code);
            $net = (int) ($nets[$it->id] ?? $it->line_cents);
            $total = $inclusive || $rate <= 0 ? $net : $net + (int) round($net * $rate / 100);
            $gross = (int) $it->unit_price_cents * (int) $it->qty;
            $gross = $inclusive || $rate <= 0 ? $gross : $gross + (int) round($gross * $rate / 100);
            $lines[] = ['name' => $it->name, 'code' => $m ? $this->itemCode($m) : 'KE3NTU0000000', 'cls' => $m?->etims_class_code ?: $this->cfg('default_class_code'), 'type' => $it->type === 'service' ? '3' : '2',
                'pkg' => $m?->etims_pkg_unit ?: 'NT', 'qtyu' => $m?->etims_qty_unit ?: 'U', 'bcd' => $m instanceof Product ? $m->barcode : null, 'qty' => (int) $it->qty, 'gross' => $gross, 'total' => $total, 'tax' => $code, 'rate' => $rate];
        }
        if ((int) $o->service_charge_cents > 0) {
            $code = $taxOn && setting('service_charge_taxable', true) ? 'B' : 'D';
            $sc = (int) $o->service_charge_cents;
            $rate = $this->rateFor($code);
            $total = $inclusive || $rate <= 0 ? $sc : $sc + (int) round($sc * $rate / 100);
            $lines[] = ['name' => 'Service charge', 'code' => (string) $this->cfg('service_charge_item_cd', 'KE3NTU9990001'), 'cls' => $this->cfg('default_class_code'), 'type' => '3', 'pkg' => 'NT', 'qtyu' => 'U', 'bcd' => null, 'qty' => 1, 'gross' => $total, 'total' => $total, 'tax' => $code, 'rate' => $rate];
        }
        // the till rounds a bill down to a whole unit: take that off the last line so the invoice equals what was charged
        if ($lines && (int) $o->rounding_cents !== 0) {
            $last = array_key_last($lines);
            $lines[$last]['total'] = max(0, $lines[$last]['total'] + (int) $o->rounding_cents);
        }

        $by = ['A' => [0, 0], 'B' => [0, 0], 'C' => [0, 0], 'D' => [0, 0], 'E' => [0, 0]];
        $items = [];
        foreach ($lines as $i => $l) {
            $tax = $l['rate'] > 0 ? (int) round($l['total'] * $l['rate'] / (100 + $l['rate'])) : 0;
            $by[$l['tax']][0] += $l['total'];
            $by[$l['tax']][1] += $tax;
            $dc = max(0, $l['gross'] - $l['total']);
            $items[] = [
                'itemSeq' => $i + 1, 'itemCd' => $l['code'], 'itemClsCd' => $l['cls'], 'itemNm' => mb_substr($l['name'], 0, 200), 'bcd' => $l['bcd'], 'pkgUnitCd' => $l['pkg'], 'pkg' => $l['qty'],
                'qtyUnitCd' => $l['qtyu'], 'qty' => $l['qty'], 'prc' => $this->m(intdiv($l['gross'], max(1, $l['qty']))), 'splyAmt' => $this->m($l['gross']), 'dcRt' => $l['gross'] > 0 ? round($dc * 100 / $l['gross'], 2) : 0,
                'dcAmt' => $this->m($dc), 'isrccCd' => null, 'isrccNm' => null, 'isrcRt' => null, 'isrcAmt' => null, 'taxTyCd' => $l['tax'], 'taxblAmt' => $this->m($l['total']), 'taxAmt' => $this->m($tax), 'totAmt' => $this->m($l['total']),
            ];
        }
        $totTax = array_sum(array_column($by, 1));
        $totBase = array_sum(array_column($by, 0));
        $now = now('Africa/Nairobi');
        $c = $o->customer;
        $isCredit = $inv->type === 'R';
        $body = [
            'invcNo' => $inv->invc_no, 'orgInvcNo' => $inv->org_invc_no ?? 0, 'custTin' => $c?->kra_pin ?: null, 'prcOrdCd' => null, 'custNm' => $c?->name ?: 'Walk-in client',
            'salesTyCd' => 'N', 'rcptTyCd' => $isCredit ? 'R' : 'S', 'pmtTyCd' => $this->payCode($o), 'salesSttsCd' => '02', 'cfmDt' => $now->format('YmdHis'), 'salesDt' => $now->format('Ymd'),
            'stockRlsDt' => $o->items->where('type', 'product')->isNotEmpty() ? $now->format('YmdHis') : null, 'cnclReqDt' => null, 'cnclDt' => null, 'rfdDt' => $isCredit ? $now->format('YmdHis') : null, 'rfdRsnCd' => $isCredit ? (string) $this->cfg('refund_reason_code', '06') : null,
            'totItemCnt' => count($items),
        ];
        foreach (['A', 'B', 'C', 'D', 'E'] as $t) {
            $body['taxblAmt'.$t] = $this->m($by[$t][0]);
            $body['taxRt'.$t] = $this->rateFor($t);
            $body['taxAmt'.$t] = $this->m($by[$t][1]);
        }
        $body += [
            'totTaxblAmt' => $this->m($totBase), 'totTaxAmt' => $this->m($totTax), 'totAmt' => $this->m($totBase), 'prchrAcptcYn' => 'N', 'remark' => $isCredit ? mb_substr((string) $reason, 0, 400) : null,
            'regrId' => (string) ($o->staff_id ?: 'POS'), 'regrNm' => mb_substr((string) ($o->cashier?->name ?: 'MensaSpa'), 0, 60), 'modrId' => (string) ($o->staff_id ?: 'POS'), 'modrNm' => mb_substr((string) ($o->cashier?->name ?: 'MensaSpa'), 0, 60),
            'receipt' => [
                'custTin' => $c?->kra_pin ?: null, 'custMblNo' => $c?->phone ? preg_replace('/\D+/', '', $c->phone) : null, 'rptNo' => $inv->invc_no, 'trdeNm' => mb_substr((string) $this->cfg('trade_name', setting('business_name')), 0, 20),
                'adrs' => mb_substr((string) $this->cfg('address', setting('business_address')), 0, 20), 'topMsg' => mb_substr((string) $this->cfg('top_message', ''), 0, 20), 'btmMsg' => mb_substr((string) $this->cfg('bottom_message', 'Asante sana'), 0, 20), 'prchrAcptcYn' => 'N',
            ],
            'itemList' => $items,
        ];

        return $body;
    }

    private function m(int $cents): float
    {
        return round($cents / 100, 2);
    }

    /** Send one invoice. A network failure leaves it pending so it is sent again with the SAME number. */
    public function submit(EtimsInvoice $inv): EtimsInvoice
    {
        $inv = EtimsInvoice::whereKey($inv->id)->lockForUpdate()->first() ?? $inv;
        if ($inv->status === 'sent') {
            return $inv;
        }
        $inv->attempts = (int) $inv->attempts + 1;
        $r = $this->client->call('saveTrnsSalesOsdc', (array) $inv->request);
        $inv->response = $r['raw'];
        if ($r['ok'] && is_array($r['data'])) {
            $d = $r['data'];
            $inv->fill([
                'status' => 'sent', 'rcpt_no' => (string) ($d['rcptNo'] ?? ''), 'tot_rcpt_no' => (string) ($d['totRcptNo'] ?? ''), 'intrl_data' => (string) ($d['intrlData'] ?? ''), 'rcpt_sign' => (string) ($d['rcptSign'] ?? ''),
                'sdc_id' => (string) ($d['sdcId'] ?? ''), 'mrc_no' => (string) ($d['mrcNo'] ?? ''), 'sdc_datetime' => (string) ($d['vsdcRcptPbctDate'] ?? ''), 'sent_at' => now(), 'last_error' => null,
                'qr_url' => ! empty($d['rcptSign']) ? $this->client->qrUrl((string) $d['rcptSign']) : null,
            ]);
        } else {
            // 'NET' means we do not know whether KRA got it: keep trying with the same number. Anything else is a rejection that needs a fix.
            $inv->status = $r['code'] === 'NET' || str_starts_with((string) $r['code'], 'HTTP5') ? 'uncertain' : 'rejected';
            $inv->last_error = mb_substr($r['code'].': '.$r['msg'], 0, 500);
        }
        $inv->save();

        return $inv;
    }

    /** Rebuild the body from the order (after fixing an item) and send it again under the same invoice number. */
    public function resend(EtimsInvoice $inv): EtimsInvoice
    {
        $o = Order::with(['items', 'customer', 'payments', 'cashier'])->findOrFail($inv->order_id);
        $inv->update(['request' => $this->payload($o, $inv, 'Refund'), 'status' => 'pending']);

        return $this->submit($inv);
    }

    public function retryPending(): int
    {
        $n = 0;
        EtimsInvoice::whereIn('status', ['pending', 'uncertain'])->where('attempts', '<', 12)->orderBy('invc_no')->limit(50)->each(function (EtimsInvoice $i) use (&$n) {
            $this->submit($i);
            $n++;
        });

        return $n;
    }
}
