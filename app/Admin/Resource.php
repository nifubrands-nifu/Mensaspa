<?php

namespace App\Admin;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A back-office list + form described as data. The generic controller turns this into screens, so a catalogue table
 * costs a few lines instead of a controller and four views.
 *
 * Field types: text, textarea, number, money (stored as *_cents), select, checkbox, color, date, email, tel, password, relation (select from a model).
 */
abstract class Resource
{
    abstract public function model(): string;

    abstract public function title(): string;      // "Services"

    abstract public function singular(): string;   // "Service"

    public function perm(): string
    {
        return 'settings.manage';
    }

    /** @return array<int,array<string,mixed>> */
    abstract public function columns(): array;     // [['key'=>'name','label'=>'Name','type'=>'text|money|bool|badge|color|relation:rel.name']]

    /** @return array<int,array<string,mixed>> */
    abstract public function fields(?Model $m): array;

    public function query(): Builder
    {
        return ($this->model())::query();
    }

    public function order(Builder $q): Builder
    {
        return $q->orderByDesc('id');
    }

    public function search(): array
    {
        return ['name'];
    }

    public function with(): array
    {
        return [];
    }

    public function rules(?Model $m): array
    {
        $r = [];
        foreach ($this->fields($m) as $f) {
            if (! empty($f['rules'])) {
                $r[$f['name']] = $f['rules'];
            }
        }

        return $r;
    }

    /** Last chance to change what is saved (hash a PIN, set a default). */
    public function prepare(array $data, ?Model $m): array
    {
        return $data;
    }

    public function saved(Model $m, array $data, bool $created): void {}

    public function canDelete(Model $m): ?string
    {
        return null;   // return a reason to refuse
    }

    /** Extra links shown on each row: [['label'=>'Schedule','route'=>'admin.staff.schedule']] (gets the id). */
    public function rowLinks(): array
    {
        return [];
    }

    public function softDeletes(): bool
    {
        return in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($this->model()), true);
    }

    public function help(): ?string
    {
        return null;
    }
}
