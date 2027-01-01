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
            ['key' => 'guest_house_name', 'value' => 'Hotel Management System', 'group' => 'general', 'type' => 'string'],
            ['key' => 'guest_house_subtitle', 'value' => 'Hospitality & Financial Ledger', 'group' => 'general', 'type' => 'string'],
            ['key' => 'guest_house_tagline', 'value' => 'Multi-Property Hospitality & Ledger Control', 'group' => 'general', 'type' => 'string'],
            ['key' => 'guest_house_address', 'value' => 'Main Hospitality District, Makkah & Madinah Operations', 'group' => 'general', 'type' => 'string'],
            ['key' => 'guest_house_phone', 'value' => '+966 50 000 0000', 'group' => 'general', 'type' => 'string'],
            ['key' => 'guest_house_email', 'value' => 'info@hotelmanagement.com', 'group' => 'general', 'type' => 'string'],
            ['key' => 'guest_house_website', 'value' => 'https://hotelmanagement.com', 'group' => 'general', 'type' => 'string'],
            ['key' => 'currency_symbol', 'value' => 'SAR', 'group' => 'general', 'type' => 'string'],
            ['key' => 'currency_code', 'value' => 'SAR', 'group' => 'general', 'type' => 'string'],
            ['key' => 'timezone', 'value' => 'Asia/Riyadh', 'group' => 'general', 'type' => 'string'],
            ['key' => 'date_format', 'value' => 'd-M-y', 'group' => 'general', 'type' => 'string'],
            ['key' => 'guest_rating', 'value' => '4.9', 'group' => 'general', 'type' => 'string'],

            // Branding / Promo card
            ['key' => 'logo_path', 'value' => '', 'group' => 'branding', 'type' => 'file'],
            ['key' => 'promo_image_path', 'value' => '', 'group' => 'branding', 'type' => 'file'],
            ['key' => 'promo_title', 'value' => 'Hotel Management System', 'group' => 'branding', 'type' => 'string'],
            ['key' => 'promo_description', 'value' => 'Multi-Hotel Operations • Group & PEX Reservations • Real-Time Financial Ledger', 'group' => 'branding', 'type' => 'string'],
            ['key' => 'promo_badge_text', 'value' => 'Executive Hospitality Suite', 'group' => 'branding', 'type' => 'string'],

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
