<?php

namespace App\Http\Controllers;

abstract class Controller
{
    protected function ok(array $data = [], int $status = 200)
    {
        return response()->json(['ok' => true] + $data, $status);
    }
}
