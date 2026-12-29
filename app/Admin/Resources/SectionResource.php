<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\Section;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SectionResource extends Resource
{
    public function model(): string { return Section::class; }
    public function title(): string { return 'Sections'; }
    public function singular(): string { return 'Section'; }
    public function perm(): string { return 'services.manage'; }
    public function order(Builder $q): Builder { return $q->orderBy('sort')->orderBy('name'); }
    public function help(): ?string { return 'A section is a part of the spa with its own rooms: the massage wing, the nail bar, the sauna. Rooms belong to a section; services can name the section they normally happen in. The Operations page shows each section\'s occupancy and activity.'; }

    public function columns(): array
    {
        return [['key' => 'name', 'label' => 'Section'], ['key' => 'kind', 'label' => 'Kind', 'type' => 'badge'], ['key' => 'color', 'label' => 'Colour', 'type' => 'color'], ['key' => 'sort', 'label' => 'Order'], ['key' => 'active', 'label' => 'Active', 'type' => 'bool']];
    }

    public function fields(?Model $m): array
    {
        return [
            ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => 'required|string|max:60'],
            ['name' => 'kind', 'label' => 'Kind', 'type' => 'select', 'options' => ['' => 'Not set', 'massage' => 'Massage', 'facial' => 'Facial', 'nails' => 'Nails', 'sauna' => 'Sauna and steam', 'hair' => 'Hair', 'other' => 'Other'], 'rules' => 'nullable|string|max:20'],
            ['name' => 'color', 'label' => 'Colour', 'type' => 'color', 'default' => '#00B8D9', 'palette' => config('spa.tile_palette'), 'rules' => 'required|string|max:9'],
            ['name' => 'sort', 'label' => 'Position', 'type' => 'number', 'default' => 0, 'rules' => 'nullable|integer|min:0'],
            ['name' => 'notes', 'label' => 'Notes', 'type' => 'textarea', 'rules' => 'nullable|string|max:500'],
            ['name' => 'active', 'label' => 'In use', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function prepare(array $data, ?Model $m): array
    {
        if (array_key_exists('kind', $data) && $data['kind'] === '') {
            $data['kind'] = null;
        }

        return $data;
    }

    public function canDelete(Model $m): ?string
    {
        return $m->rooms()->exists() ? 'This section still has rooms. Move them to another section first.' : null;
    }
}
