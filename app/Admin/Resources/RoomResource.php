<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\Room;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class RoomResource extends Resource
{
    public function model(): string { return Room::class; }
    public function title(): string { return 'Rooms'; }
    public function singular(): string { return 'Room'; }
    public function perm(): string { return 'services.manage'; }
    public function order(Builder $q): Builder { return $q->orderBy('section_id')->orderBy('sort')->orderBy('name'); }
    public function with(): array { return ['section']; }

    public function columns(): array
    {
        return [['key' => 'name', 'label' => 'Room'], ['key' => 'section.name', 'label' => 'Section'], ['key' => 'type', 'label' => 'Type'], ['key' => 'capacity', 'label' => 'Capacity'], ['key' => 'active', 'label' => 'Active', 'type' => 'bool']];
    }

    public function fields(?Model $m): array
    {
        return [
            ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => 'required|string|max:60'],
            ['name' => 'section_id', 'label' => 'Section', 'type' => 'relation', 'model' => \App\Models\Section::class, 'where' => ['active' => true], 'nullable' => true, 'rules' => 'nullable|exists:sections,id'],
            ['name' => 'type', 'label' => 'Type', 'type' => 'text', 'rules' => 'nullable|string|max:40', 'help' => 'massage, facial, couples, sauna, nails...'],
            ['name' => 'capacity', 'label' => 'People at once', 'type' => 'number', 'default' => 1, 'rules' => 'required|integer|min:1|max:20'],
            ['name' => 'sort', 'label' => 'Position in the section', 'type' => 'number', 'default' => 0, 'rules' => 'nullable|integer|min:0'],
            ['name' => 'active', 'label' => 'In use', 'type' => 'checkbox', 'default' => true],
        ];
    }
}
