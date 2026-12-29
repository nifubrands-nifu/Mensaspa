<?php

namespace App\Admin\Resources;

use App\Admin\Resource;

class Registry
{
    public const MAP = [
        'categories' => CategoryResource::class,
        'services' => ServiceResource::class,
        'sections' => SectionResource::class,
        'rooms' => RoomResource::class,
        'staff' => StaffResource::class,
        'customers' => CustomerResource::class,
        'products' => ProductResource::class,
        'suppliers' => SupplierResource::class,
        'expense-categories' => ExpenseCategoryResource::class,
        'expenses' => ExpenseResource::class,
        'discounts' => DiscountResource::class,
        'loyalty-tiers' => LoyaltyTierResource::class,
    ];

    public static function get(string $slug): Resource
    {
        $c = self::MAP[$slug] ?? null;
        abort_unless($c, 404);

        return new $c;
    }
}
