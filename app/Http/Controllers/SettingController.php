<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $settings = Setting::getAllCached();
        $policeColumns = json_decode($settings['police_report_columns'] ?? '[]', true) ?: [];
        $enabledMethods = json_decode($settings['enabled_payment_methods'] ?? '[]', true) ?: ['cash', 'bank_transfer', 'jazzcash', 'easypaisa'];
        $activityLogs = ActivityLog::with('user')->latest('id')->limit(25)->get();

        return view('settings.index', compact('settings', 'policeColumns', 'enabledMethods', 'activityLogs'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'guest_house_name' => ['required', 'string', 'max:255'],
            'guest_house_subtitle' => ['required', 'string', 'max:255'],
            'guest_house_tagline' => ['nullable', 'string', 'max:255'],
            'guest_house_address' => ['required', 'string', 'max:500'],
            'guest_house_phone' => ['nullable', 'string', 'max:50'],
            'guest_house_email' => ['nullable', 'email', 'max:255'],
            'guest_house_website' => ['nullable', 'string', 'max:255'],
            'currency_symbol' => ['required', 'string', 'max:15'],
            'currency_code' => ['required', 'string', 'max:10'],
            'timezone' => ['required', 'string', 'max:60'],
            'date_format' => ['required', 'string', 'max:20'],
            'guest_rating' => ['required', 'numeric', 'min:1', 'max:5'],
            'promo_title' => ['nullable', 'string', 'max:255'],
            'promo_description' => ['nullable', 'string', 'max:500'],
            'promo_badge_text' => ['nullable', 'string', 'max:255'],
            'tax_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'default_room_price' => ['required', 'numeric', 'min:0'],
            'extra_bed_default_charge' => ['required', 'numeric', 'min:0'],
            'late_checkout_charge' => ['required', 'numeric', 'min:0'],
            'default_checkin_time' => ['required', 'string', 'max:10'],
            'default_checkout_time' => ['required', 'string', 'max:10'],
            'booking_prefix' => ['required', 'string', 'max:15'],
            'invoice_prefix' => ['required', 'string', 'max:15'],
            'receipt_prefix' => ['required', 'string', 'max:15'],
            'invoice_footer_note' => ['nullable', 'string', 'max:500'],
            'police_station_name' => ['nullable', 'string', 'max:255'],
            'police_report_columns' => ['nullable', 'array'],
            'enabled_payment_methods' => ['nullable', 'array'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,svg,webp', 'max:2048'],
            'promo_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $groupMap = [
            'guest_house_name' => 'general',
            'guest_house_subtitle' => 'general',
            'guest_house_tagline' => 'general',
            'guest_house_address' => 'general',
            'guest_house_phone' => 'general',
            'guest_house_email' => 'general',
            'guest_house_website' => 'general',
            'currency_symbol' => 'general',
            'currency_code' => 'general',
            'timezone' => 'general',
            'date_format' => 'general',
            'guest_rating' => 'general',
            'promo_title' => 'branding',
            'promo_description' => 'branding',
            'promo_badge_text' => 'branding',
            'tax_percentage' => 'financial',
            'default_room_price' => 'financial',
            'extra_bed_default_charge' => 'financial',
            'late_checkout_charge' => 'financial',
            'default_checkin_time' => 'booking',
            'default_checkout_time' => 'booking',
            'booking_prefix' => 'booking',
            'invoice_prefix' => 'booking',
            'receipt_prefix' => 'booking',
            'invoice_footer_note' => 'invoice',
            'police_station_name' => 'police',
        ];

        foreach ($groupMap as $key => $group) {
            if (array_key_exists($key, $validated)) {
                Setting::setValue($key, $validated[$key] ?? '', $group);
            }
        }

        Setting::setValue(
            'police_report_columns',
            $validated['police_report_columns'] ?? ['booking_number', 'guest_name', 'cnic', 'phone', 'room_number', 'check_in_date', 'check_out_date'],
            'police',
            'json'
        );

        Setting::setValue(
            'enabled_payment_methods',
            $validated['enabled_payment_methods'] ?? ['cash'],
            'financial',
            'json'
        );

        if ($request->hasFile('logo')) {
            $old = Setting::getValue('logo_path');
            if ($old && Storage::disk('public')->exists($old)) {
                Storage::disk('public')->delete($old);
            }
            $path = $request->file('logo')->store('branding', 'public');
            Setting::setValue('logo_path', $path, 'branding', 'file');
        }

        if ($request->hasFile('promo_image')) {
            $old = Setting::getValue('promo_image_path');
            if ($old && Storage::disk('public')->exists($old)) {
                Storage::disk('public')->delete($old);
            }
            $path = $request->file('promo_image')->store('branding', 'public');
            Setting::setValue('promo_image_path', $path, 'branding', 'file');
        }

        ActivityLog::record('updated', 'settings', 'Updated system configuration settings');

        return back()->with('success', 'System settings saved successfully.');
    }
}
