<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Payments\PaymentManager;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class PaymentSetupController extends Controller
{
    public function __construct(private PaymentManager $manager) {}

    public function index()
    {
        $this->manager->ensureRows();
        $cards = [];
        foreach ($this->manager->codes() as $code) {
            $class = $this->manager->class($code);
            $row = $this->manager->row($code);
            $cards[] = ['code' => $code, 'label' => $class::label(), 'tender' => $class::tender(), 'schema' => $class::configSchema(), 'row' => $row, 'settings' => $row->settings(), 'webhook' => $this->manager->webhookUrl($code)];
        }

        return view('admin.payments', ['cards' => $cards]);
    }

    public function save(Request $request, string $code)
    {
        $class = $this->manager->class($code);
        abort_unless($class, 404);
        $row = $this->manager->row($code);
        $old = $row->settings();
        $new = $old;
        foreach ($class::configSchema() as $f) {
            $k = $f['key'];
            $v = $request->input($k);
            // a secret left blank keeps the saved one
            if (in_array($f['type'], ['secret'], true) && ($v === null || $v === '')) {
                continue;
            }
            $new[$k] = $v;
        }
        $row->saveSettings($new);
        $row->enabled = $request->boolean('enabled');
        $row->save();
        AuditLogger::log('payment_provider_saved', $row, ['code' => $code, 'enabled' => $row->enabled]);

        return back()->with('status', $class::label().' saved.');
    }

    public function test(string $code)
    {
        $provider = $this->manager->make($code);
        abort_unless($provider, 404);
        $r = $provider->test();
        $row = $this->manager->row($code);
        $row->update(['last_test_ok' => (bool) $r['ok'], 'last_test_message' => mb_substr((string) $r['message'], 0, 240), 'last_test_at' => now()]);

        return back()->with($r['ok'] ? 'status' : 'error', $r['message']);
    }

    public function action(string $code, string $action)
    {
        $provider = $this->manager->make($code);
        abort_unless($provider, 404);
        $r = $provider->action($action, ['webhook_url' => $this->manager->webhookUrl($code), 'callback_base' => $this->manager->webhookUrl($code)]);
        if (! empty($r['config'])) {
            $row = $this->manager->row($code);
            $row->saveSettings(array_merge($row->settings(), $r['config']));
            $row->save();
        }

        return back()->with($r['ok'] ? 'status' : 'error', $r['message']);
    }

    public function log()
    {
        $payments = Payment::with('order', 'staff')->latest('id')->paginate(40);
        $events = PaymentEvent::latest('id')->limit(40)->get();

        return view('admin.payment-log', ['payments' => $payments, 'events' => $events]);
    }
}
