<?php

use App\Services\Comms\TemplateCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Bring existing seeded records in line with the new Meta-ready bodies and
        // parameter order. The editable SMS copy, channel choices and active flags remain untouched.
        foreach (TemplateCatalog::defs() as $d) {
            [$event, $aud, $name, $group, $sms, $wa, $waTpl, $params] = array_slice($d, 0, 8);
            $values = [
                'whatsapp_body' => $wa,
                'wa_template' => $waTpl,
                'wa_language' => 'en',
                'wa_params' => json_encode($params),
                'updated_at' => now(),
            ];
            $query = DB::table('message_templates')->where('event', $event)->where('audience', $aud);
            if ($query->exists()) {
                $query->update($values);
            } else {
                // Ensure the new checkout PDF receipt template appears in Communications > Templates.
                DB::table('message_templates')->insert(array_merge([
                    'event' => $event, 'audience' => $aud, 'name' => $name,
                    'sms_body' => $sms, 'channels' => json_encode($d[8] ?? ['whatsapp']),
                    'is_marketing' => (bool) ($d[9] ?? false), 'active' => true,
                    'created_at' => now(),
                ], $values));
            }
        }
    }

    public function down(): void
    {
        // The previous template text may have been edited by owners, so this migration
        // intentionally does not attempt to restore potentially stale/overwritten copies.
    }
};
