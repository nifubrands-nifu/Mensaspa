<?php

namespace Database\Seeders;

use App\Models\ExpenseCategory;
use App\Models\LoyaltyTier;
use App\Models\Role;
use App\Models\Staff;
use App\Payments\PaymentManager;
use App\Support\Settings;
use Illuminate\Database\Seeder;

/** The essentials every install needs. Run DemoSeeder as well for a spa full of sample data. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app(PaymentManager::class)->ensureRows();
        app(\App\Services\Comms\TemplateCatalog::class)->seed();

        foreach (config('spa.roles') as $slug => $def) {
            Role::firstOrCreate(['slug' => $slug], [
                'name' => $def['label'], 'perms' => $def['perms'], 'max_discount_percent' => $def['max_discount_percent'] ?? null,
                'max_refund_cents' => $def['max_refund_cents'] ?? null, 'needs_clock_in' => $def['needs_clock_in'] ?? true,
                'backoffice' => $def['backoffice'] ?? false, 'is_system' => $slug === 'owner',
            ]);
        }
        Role::forget();

        foreach ([['Rent', 'rent'], ['Utilities (water, power, internet)', 'utilities'], ['Linen and laundry', 'stock'], ['Products and supplies', 'stock'], ['Marketing', 'marketing'], ['Repairs and maintenance', 'operating'], ['Licences and insurance', 'operating'], ['Cleaning', 'operating'], ['Other', 'other']] as [$n, $k]) {
            ExpenseCategory::firstOrCreate(['name' => $n], ['kind' => $k, 'active' => true]);
        }

        foreach ([['Member', 0, 1, 0, '#A58878'], ['Silver', 3000000, 1.25, 0, '#9aa5b8'], ['Gold', 10000000, 1.5, 5, '#F5B800']] as [$n, $min, $mult, $disc, $col]) {
            LoyaltyTier::firstOrCreate(['name' => $n], ['min_lifetime_spend_cents' => $min, 'earn_multiplier' => $mult, 'discount_percent' => $disc, 'color' => $col, 'active' => true]);
        }

        if (! Staff::where('role', 'owner')->exists()) {
            $password = env('SEED_OWNER_PASSWORD', 'ChangeMe-2026!');
            $owner = Staff::create([
                'name' => env('SEED_OWNER_NAME', 'Owner'), 'email' => env('SEED_OWNER_EMAIL', 'owner@mensaspa.test'), 'password' => $password,
                'role' => 'owner', 'is_therapist' => false, 'pay_type' => 'salary', 'active' => true, 'color' => '#072D59',
            ]);
            $owner->setPin(env('SEED_OWNER_PIN', '1234'));
            $owner->save();
            $this->command?->warn('Owner created: '.$owner->email.' / '.$password.' and PIN '.env('SEED_OWNER_PIN', '1234').'. Change both after signing in (Staff).');
        }
        Settings::flush();
    }
}
