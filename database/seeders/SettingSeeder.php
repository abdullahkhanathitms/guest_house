<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            // General
            ['key' => 'guest_house_name', 'value' => 'Karista Guest House', 'group' => 'general', 'type' => 'string'],
            ['key' => 'guest_house_subtitle', 'value' => 'Management System', 'group' => 'general', 'type' => 'string'],
            ['key' => 'guest_house_tagline', 'value' => 'Your Comfort, Our Priority — 24/7', 'group' => 'general', 'type' => 'string'],
            ['key' => 'guest_house_address', 'value' => 'Main Bypass Road, Chona Factory Near Gup Shup Pizza Cafe, Mirpurkhas', 'group' => 'general', 'type' => 'string'],
            ['key' => 'guest_house_phone', 'value' => '+92 300 0000000', 'group' => 'general', 'type' => 'string'],
            ['key' => 'guest_house_email', 'value' => 'info@karistaguesthouse.com', 'group' => 'general', 'type' => 'string'],
            ['key' => 'guest_house_website', 'value' => 'https://karistaguesthouse.com', 'group' => 'general', 'type' => 'string'],
            ['key' => 'currency_symbol', 'value' => 'Rs.', 'group' => 'general', 'type' => 'string'],
            ['key' => 'currency_code', 'value' => 'PKR', 'group' => 'general', 'type' => 'string'],
            ['key' => 'timezone', 'value' => 'Asia/Karachi', 'group' => 'general', 'type' => 'string'],
            ['key' => 'date_format', 'value' => 'd-m-Y', 'group' => 'general', 'type' => 'string'],
            ['key' => 'guest_rating', 'value' => '4.8', 'group' => 'general', 'type' => 'string'],

            // Branding / Promo card
            ['key' => 'logo_path', 'value' => '', 'group' => 'branding', 'type' => 'file'],
            ['key' => 'promo_image_path', 'value' => '', 'group' => 'branding', 'type' => 'file'],
            ['key' => 'promo_title', 'value' => 'Karista Guest House', 'group' => 'branding', 'type' => 'string'],
            ['key' => 'promo_description', 'value' => 'Luxury Rooms • 24/7 AC • Generator Backup | Secure & Fully Furnished', 'group' => 'branding', 'type' => 'string'],
            ['key' => 'promo_badge_text', 'value' => 'Thank you for choosing us!', 'group' => 'branding', 'type' => 'string'],

            // Financial
            ['key' => 'tax_percentage', 'value' => '0', 'group' => 'financial', 'type' => 'number'],
            ['key' => 'default_room_price', 'value' => '5000', 'group' => 'financial', 'type' => 'number'],
            ['key' => 'extra_bed_default_charge', 'value' => '1500', 'group' => 'financial', 'type' => 'number'],
            ['key' => 'late_checkout_charge', 'value' => '1500', 'group' => 'financial', 'type' => 'number'],
            ['key' => 'enabled_payment_methods', 'value' => json_encode(['cash', 'bank_transfer', 'jazzcash', 'easypaisa']), 'group' => 'financial', 'type' => 'json'],

            // Booking
            ['key' => 'default_checkin_time', 'value' => '14:00', 'group' => 'booking', 'type' => 'string'],
            ['key' => 'default_checkout_time', 'value' => '12:00', 'group' => 'booking', 'type' => 'string'],
            ['key' => 'booking_prefix', 'value' => 'BK-', 'group' => 'booking', 'type' => 'string'],
            ['key' => 'invoice_prefix', 'value' => 'INV-', 'group' => 'booking', 'type' => 'string'],
            ['key' => 'receipt_prefix', 'value' => 'RCP-', 'group' => 'booking', 'type' => 'string'],

            // Invoice & Police Report
            ['key' => 'invoice_footer_note', 'value' => 'Thank you for staying with us. Please present this invoice at the reception upon check-out.', 'group' => 'invoice', 'type' => 'string'],
            ['key' => 'police_station_name', 'value' => 'Local Police Station, Mirpurkhas', 'group' => 'police', 'type' => 'string'],
            ['key' => 'police_report_columns', 'value' => json_encode([
                'booking_number',
                'guest_name',
                'father_husband_name',
                'cnic',
                'phone',
                'address',
                'nationality',
                'passport_number',
                'room_number',
                'check_in_date',
                'check_out_date',
            ]), 'group' => 'police', 'type' => 'json'],
        ];

        foreach ($defaults as $item) {
            Setting::updateOrCreate(
                ['key' => $item['key']],
                [
                    'value' => $item['value'],
                    'group' => $item['group'],
                    'type' => $item['type'],
                ]
            );
        }

        Setting::clearCache();
    }
}
