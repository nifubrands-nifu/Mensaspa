<?php

namespace App\Services\Etims;

use App\Integrations\IntegrationManager;
use Illuminate\Support\Facades\Http;

/** The KRA OSCU gateway: JSON over HTTPS. tin, bhfId and the communication key travel in the headers; the same tin and bhfId are in the body. */
class EtimsClient
{
    public function __construct(private IntegrationManager $int) {}

    public function settings(): array
    {
        return $this->int->settings('etims');
    }

    public function live(): bool
    {
        return ($this->settings()['environment'] ?? 'sandbox') === 'live';
    }

    public function base(): string
    {
        return $this->live() ? 'https://etims-api.kra.go.ke/etims-api' : 'https://etims-api-sbx.kra.go.ke/etims-api';
    }

    /** Where the QR code on a receipt points: tin + branch + receipt signature. */
    public function qrUrl(string $rcptSign): string
    {
        $s = $this->settings();
        $host = $this->live() ? 'https://etims.kra.go.ke' : 'https://etims-sbx.kra.go.ke';

        return $host.'/common/link/etims/receipt/indexEtimsReceptData?Data='.($s['tin'] ?? '').($s['bhf_id'] ?? '00').$rcptSign;
    }

    /** @return array{ok:bool, code:?string, msg:?string, data:mixed, raw:array} */
    public function call(string $endpoint, array $body, bool $withKey = true): array
    {
        $s = $this->settings();
        $headers = ['tin' => (string) ($s['tin'] ?? ''), 'bhfId' => (string) ($s['bhf_id'] ?? '00')];
        if ($withKey && ! empty($s['cmc_key'])) {
            $headers['cmcKey'] = (string) $s['cmc_key'];
        }
        $body = ['tin' => $headers['tin'], 'bhfId' => $headers['bhfId']] + $body;
        try {
            $r = Http::withHeaders($headers)->acceptJson()->asJson()->timeout(40)->post($this->base().'/'.ltrim($endpoint, '/'), $body);
        } catch (\Throwable $e) {
            return ['ok' => false, 'code' => 'NET', 'msg' => 'No answer from KRA: '.$e->getMessage(), 'data' => null, 'raw' => []];
        }
        $j = $r->json() ?: [];
        $code = (string) ($j['resultCd'] ?? ($r->successful() ? '' : 'HTTP'.$r->status()));

        return ['ok' => $code === '000', 'code' => $code, 'msg' => (string) ($j['resultMsg'] ?? ($r->successful() ? '' : 'HTTP '.$r->status())), 'data' => $j['data'] ?? null, 'raw' => $j];
    }
}
