<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CustomerExperienceBrandingController extends Controller
{
    public function index()
    {
        return view('admin.customer-experience-branding');
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'wallet_brand_color' => ['required','regex:/^#[0-9A-Fa-f]{6}$/'],
            'wallet_accent_color' => ['required','regex:/^#[0-9A-Fa-f]{6}$/'],
            'wallet_background_color' => ['required','regex:/^#[0-9A-Fa-f]{6}$/'],
            'gift_card_brand_color' => ['required','regex:/^#[0-9A-Fa-f]{6}$/'],
            'gift_card_accent_color' => ['required','regex:/^#[0-9A-Fa-f]{6}$/'],
            'gift_card_text_color' => ['required','regex:/^#[0-9A-Fa-f]{6}$/'],
            'gift_card_title' => ['nullable','string','max:80'],
            'gift_card_message' => ['nullable','string','max:180'],
        ]);
        Settings::setMany($data);
        return back()->with('status', 'Customer wallet and gift card branding saved.');
    }

    public function upload(Request $request)
    {
        $data = $request->validate([
            'asset' => ['required','image','mimes:png,jpg,jpeg,webp','max:5120'],
            'target' => ['required','in:wallet_logo,wallet_banner,gift_card_logo,gift_card_image'],
        ]);
        $key = match ($data['target']) {
            'wallet_logo' => 'wallet_brand_logo',
            'wallet_banner' => 'wallet_banner_image',
            'gift_card_logo' => 'gift_card_brand_logo',
            default => 'gift_card_background_image',
        };
        $old = Settings::get($key);
        if ($old && str_starts_with($old, '/storage/')) Storage::disk('public')->delete(substr($old, 9));
        $path = $request->file('asset')->store('spa-branding/customer-experience', 'public');
        Settings::set($key, Storage::disk('public')->url($path));
        return back()->with('status', 'Branding image uploaded.');
    }

    public function remove(Request $request)
    {
        $data = $request->validate(['target' => ['required','in:wallet_logo,wallet_banner,gift_card_logo,gift_card_image']]);
        $key = match ($data['target']) {
            'wallet_logo' => 'wallet_brand_logo', 'wallet_banner' => 'wallet_banner_image',
            'gift_card_logo' => 'gift_card_brand_logo', default => 'gift_card_background_image',
        };
        $old = Settings::get($key);
        if ($old && str_starts_with($old, '/storage/')) Storage::disk('public')->delete(substr($old, 9));
        Settings::set($key, null);
        return back()->with('status', 'Branding image removed.');
    }
}
