<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\Room;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CategoryResource extends Resource
{
    public function model(): string { return ServiceCategory::class; }
    public function title(): string { return 'Categories'; }
    public function singular(): string { return 'Category'; }
    public function perm(): string { return 'services.manage'; }
    public function order(Builder $q): Builder { return $q->orderBy('sort')->orderBy('name'); }
    public function help(): ?string { return 'Categories are the coloured tiles on the till. "Service" categories hold treatments, "Retail" categories hold products you sell.'; }

    public function columns(): array
    {
        return [['key' => 'name', 'label' => 'Name'], ['key' => 'color', 'label' => 'Tile', 'type' => 'color'], ['key' => 'kind', 'label' => 'Kind', 'type' => 'badge'], ['key' => 'sort', 'label' => 'Order'], ['key' => 'active', 'label' => 'Active', 'type' => 'bool']];
    }

    public function fields(?Model $m): array
    {
        return [
            ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => 'required|string|max:80'],
            ['name' => 'kind', 'label' => 'Kind', 'type' => 'select', 'options' => ['service' => 'Services (treatments)', 'retail' => 'Retail products'], 'default' => 'service', 'rules' => 'required|in:service,retail'],
            ['name' => 'color', 'label' => 'Tile colour', 'type' => 'color', 'default' => '#00B8D9', 'palette' => config('spa.tile_palette'), 'rules' => 'required|string|max:9'],
            ['name' => 'sort', 'label' => 'Position on the till', 'type' => 'number', 'default' => 0, 'rules' => 'nullable|integer|min:0'],
            ['name' => 'active', 'label' => 'Shown on the till', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function canDelete(Model $m): ?string
    {
        return $m->services()->exists() || $m->products()->exists() ? 'This category still has services or products. Move or remove them first.' : null;
    }
}
