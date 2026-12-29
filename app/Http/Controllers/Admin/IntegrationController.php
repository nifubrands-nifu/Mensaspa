<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Integrations\IntegrationManager;
use App\Services\AuditLogger;
use App\Services\Comms\AfricasTalkingSms;
use App\Services\Comms\WhatsAppCloud;
use App\Services\Etims\EtimsService;
use Illuminate\Http\Request;

/** Save and test the settings of Africa's Talking, WhatsApp and eTIMS. Secrets left blank keep their saved value. */
class IntegrationController extends Controller
{
    public function __construct(private IntegrationManager $int) {}

    private function guard(string $code): void
    {
        abort_unless(isset(IntegrationManager::LABELS[$code]), 404);
        $perm = $code === 'etims' ? 'etims.manage' : 'comms.manage';
        abort_unless(auth()->user()->hasPerm($perm), 403, 'You are not allowed to change this.');
    }

    public function save(Request $request, string $code)
    {
        $this->guard($code);
        $row = $this->int->row($code);
        $new = $row->settings();
        foreach (IntegrationManager::schema($code) as $f) {
            $v = $request->input($f['key']);
            if ($f['type'] === 'secret' && ($v === null || $v === '')) {
                continue;
            }
            $new[$f['key']] = is_string($v) ? trim($v) : $v;
        }
        $row->saveSettings($new);
        $row->enabled = $request->boolean('enabled');
        $row->save();
        AuditLogger::log('integration_saved', $row, ['code' => $code, 'enabled' => $row->enabled]);

        return back()->with('status', IntegrationManager::LABELS[$code].' saved.');
    }

    public function test(string $code)
    {
        $this->guard($code);
        $r = match ($code) {
            'africastalking' => app(AfricasTalkingSms::class)->test(),
            'whatsapp' => app(WhatsAppCloud::class)->test(),
            'etims' => app(EtimsService::class)->test(),
        };
        $this->int->row($code)->update(['last_test_ok' => (bool) $r['ok'], 'last_test_message' => mb_substr((string) $r['message'], 0, 240), 'last_test_at' => now()]);

        return back()->with($r['ok'] ? 'status' : 'error', $r['message']);
    }
}
