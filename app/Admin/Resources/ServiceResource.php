<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\Room;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ServiceResource extends Resource
{
    public function model(): string { return Service::class; }
    public function title(): string { return 'Services'; }
    public function singular(): string { return 'Service'; }
    public function perm(): string { return 'services.manage'; }
    public function with(): array { return ['category']; }
    public function search(): array { return ['name', 'code']; }
    public function order(Builder $q): Builder { return $q->orderBy('category_id')->orderBy('sort')->orderBy('name'); }
    public function help(): ?string { return 'Commission: leave empty to use the therapist\'s own rate, then the business default. A rate set here applies to everyone unless a therapist has their own rate for this service (see "Therapists").'; }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'Service'], ['key' => 'category.name', 'label' => 'Category'], ['key' => 'duration_min', 'label' => 'Minutes'],
            ['key' => 'price_cents', 'label' => 'Price', 'type' => 'money'], ['key' => 'commission', 'label' => 'Commission', 'type' => 'commission'],
            ['key' => 'online_bookable', 'label' => 'Online', 'type' => 'bool'], ['key' => 'active', 'label' => 'Active', 'type' => 'bool'],
        ];
    }

    public function rowLinks(): array
    {
        return [['label' => 'Durations', 'route' => 'admin.services.variants'], ['label' => 'Therapists', 'route' => 'admin.services.staff'], ['label' => 'Products used', 'route' => 'admin.services.recipe']];
    }

    public function fields(?Model $m): array
    {
        return [
            ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => 'required|string|max:120'],
            ['name' => 'category_id', 'label' => 'Category', 'type' => 'relation', 'model' => ServiceCategory::class, 'where' => ['kind' => 'service'], 'rules' => 'required|exists:service_categories,id'],
            ['name' => 'code', 'label' => 'Code', 'type' => 'text', 'rules' => 'nullable|string|max:30'],
            ['name' => 'description', 'label' => 'Description (shown to clients booking online)', 'type' => 'textarea', 'rules' => 'nullable|string|max:1000'],
            ['name' => 'duration_min', 'label' => 'Duration (minutes)', 'type' => 'number', 'default' => 60, 'rules' => 'required|integer|min:0|max:720'],
            ['name' => 'buffer_min', 'label' => 'Clean-up time after (minutes)', 'type' => 'number', 'default' => 10, 'rules' => 'required|integer|min:0|max:120'],
            ['name' => 'price', 'label' => 'Price', 'type' => 'money', 'column' => 'price_cents', 'rules' => 'required|numeric|min:0'],
            ['name' => 'deposit', 'label' => 'Deposit for online booking', 'type' => 'money', 'column' => 'deposit_cents', 'rules' => 'nullable|numeric|min:0'],
            ['name' => 'commission_type', 'label' => 'Commission type', 'type' => 'select', 'options' => ['' => 'Use the therapist or business rate', 'percent' => 'Percent of the sale', 'fixed' => 'Fixed amount per service'], 'rules' => 'nullable|in:percent,fixed'],
            ['name' => 'commission_value', 'label' => 'Commission value (percent or amount)', 'type' => 'number', 'step' => '0.01', 'rules' => 'nullable|numeric|min:0'],
            ['name' => 'section_id', 'label' => 'Section where it happens', 'type' => 'relation', 'model' => \App\Models\Section::class, 'where' => ['active' => true], 'nullable' => true, 'rules' => 'nullable|exists:sections,id', 'help' => 'Bookings are given a free room in this section.'],
            ['name' => 'is_timed', 'label' => 'Timed: the till shows Start and Stop and a countdown', 'type' => 'checkbox', 'default' => true],
            ['name' => 'allow_extension', 'label' => 'Clients can ask for more time', 'type' => 'checkbox', 'default' => true],
            ['name' => 'extension_step_min', 'label' => 'Extra time is added in steps of (minutes)', 'type' => 'number', 'default' => 15, 'rules' => 'nullable|integer|min:5|max:120'],
            ['name' => 'extension_price', 'label' => 'Price of each extra step (empty = in proportion to the price)', 'type' => 'money', 'column' => 'extension_price_cents', 'rules' => 'nullable|numeric|min:0'],
            ['name' => 'reminder_min', 'label' => 'Warn the therapist this many minutes before time is up', 'type' => 'number', 'default' => 10, 'rules' => 'nullable|integer|min:0|max:60'],
            ['name' => 'room_type', 'label' => 'Needs a room of type (optional)', 'type' => 'text', 'rules' => 'nullable|string|max:40', 'help' => 'Same word as the room\'s type, e.g. massage, facial, couples.'],
            ['name' => 'is_addon', 'label' => 'Add-on (no time of its own, sold on top of another service)', 'type' => 'checkbox'],
            ['name' => 'tax_exempt', 'label' => 'No tax on this service', 'type' => 'checkbox'],
            ['name' => 'online_bookable', 'label' => 'Clients can book it online', 'type' => 'checkbox', 'default' => true],
            ['name' => 'sort', 'label' => 'Position', 'type' => 'number', 'default' => 0, 'rules' => 'nullable|integer|min:0'],
            ['name' => 'active', 'label' => 'On offer', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function prepare(array $data, ?Model $m): array
    {
        foreach (['section_id', 'extension_price_cents'] as $k) {
            if (array_key_exists($k, $data) && ($data[$k] === '' || $data[$k] === 0 && $k === 'section_id')) {
                $data[$k] = null;
            }
        }
        if (($data['extension_price_cents'] ?? null) === 0) {
            $data['extension_price_cents'] = null;
        }
        if (empty($data['commission_type'])) {
            $data['commission_type'] = null;
            $data['commission_value'] = null;
        }

        return $data;
    }
}
