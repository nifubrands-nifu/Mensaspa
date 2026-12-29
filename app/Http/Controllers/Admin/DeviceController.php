<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\Staff;
use App\Services\DeviceService;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    public function index(Request $request)
    {
        $code = session('pair_code');
        $qr = null;
        if ($code) {
            try {
                $url = url('/pair?c='.$code['code']);
                $qr = (new \BaconQrCode\Writer(new \BaconQrCode\Renderer\ImageRenderer(new \BaconQrCode\Renderer\RendererStyle\RendererStyle(180, 0), new \BaconQrCode\Renderer\Image\SvgImageBackEnd)))->writeString($url);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return view('admin.devices', ['devices' => Device::with('staff', 'pairer')->latest('id')->get(), 'staff' => Staff::where('active', true)->orderBy('name')->get(), 'code' => $code, 'qr' => $qr, 'current' => $request->attributes->get('device')]);
    }

    public function code(Request $request, DeviceService $svc)
    {
        $d = $request->validate(['name' => 'required|string|max:60', 'kind' => 'required|in:till,staff,full,display', 'staff_id' => 'nullable|exists:staff,id']);
        $code = $svc->makeCode($d['kind'], $d['name'], $d['kind'] === 'staff' ? ($d['staff_id'] ?? null) : null, $request->user());

        return redirect()->route('admin.devices')->with('pair_code', ['code' => $code, 'name' => $d['name'], 'kind' => $d['kind']]);
    }

    public function revoke(Request $request, Device $device, DeviceService $svc)
    {
        if ($request->attributes->get('device')?->id === $device->id) {
            return back()->withErrors(['x' => 'You are using this device right now. Pair another one first, or remove it from a different device.']);
        }
        $svc->revoke($device, $request->user());

        return back()->with('status', $device->name.' removed. It is locked out at its next click.');
    }

    public function update(Request $request, Device $device)
    {
        $d = $request->validate(['name' => 'required|string|max:60', 'staff_id' => 'nullable|exists:staff,id']);
        $device->update(['name' => $d['name'], 'staff_id' => $device->kind === 'staff' ? ($d['staff_id'] ?? null) : null]);

        return back()->with('status', 'Saved.');
    }
}
