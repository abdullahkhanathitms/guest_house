@extends('layouts.app')

@section('title', 'Settings')

@section('content')
<div class="gh-page-header">
    <div class="gh-page-head-left">
        <div class="gh-page-icon"><i class="fa-solid fa-gear" aria-hidden="true"></i></div>
        <div>
            <h2 class="gh-page-title">Settings &amp; System Configuration</h2>
            <div class="gh-page-subtitle">Configure hotel branding, SAR currency, taxes, prefixes, police register columns, and user access</div>
        </div>
    </div>
    @permission('users.manage')
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('users.index') }}" class="btn btn-outline-hotel"><i class="fa-solid fa-users" aria-hidden="true"></i> Users</a>
        <a href="{{ route('roles.index') }}" class="btn btn-outline-hotel"><i class="fa-solid fa-user-shield" aria-hidden="true"></i> Roles &amp; Permissions</a>
    </div>
    @endpermission
</div>

<form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    <div class="row g-3">
        <!-- General & Branding -->
        <div class="col-lg-6">
            <div class="gh-card p-3 p-md-4 h-100">
                <div class="gh-section-heading mb-3">
                    <i class="fa-solid fa-palette" aria-hidden="true"></i>
                    <span>General &amp; Branding Settings</span>
                </div>
                <div class="row g-2">
                    <div class="col-md-6"><label class="form-label small">System / Company Name *</label><input type="text" name="guest_house_name" class="form-control" value="{{ $settings['guest_house_name'] ?? 'Hotel Management System' }}" required></div>
                    <div class="col-md-6"><label class="form-label small">System Subtitle *</label><input type="text" name="guest_house_subtitle" class="form-control" value="{{ $settings['guest_house_subtitle'] ?? '' }}" required></div>
                    <div class="col-12"><label class="form-label small">Tagline</label><input type="text" name="guest_house_tagline" class="form-control" value="{{ $settings['guest_house_tagline'] ?? '' }}"></div>
                    <div class="col-12"><label class="form-label small">Complete Address *</label><input type="text" name="guest_house_address" class="form-control" value="{{ $settings['guest_house_address'] ?? '' }}" required></div>
                    <div class="col-md-4"><label class="form-label small">Phone</label><input type="text" name="guest_house_phone" class="form-control" value="{{ $settings['guest_house_phone'] ?? '' }}"></div>
                    <div class="col-md-4"><label class="form-label small">Email</label><input type="email" name="guest_house_email" class="form-control" value="{{ $settings['guest_house_email'] ?? '' }}"></div>
                    <div class="col-md-4"><label class="form-label small">Website</label><input type="text" name="guest_house_website" class="form-control" value="{{ $settings['guest_house_website'] ?? '' }}"></div>
                    <div class="col-md-3"><label class="form-label small">Currency *</label><input type="text" name="currency_symbol" class="form-control" value="{{ $settings['currency_symbol'] ?? 'SAR' }}" required></div>
                    <div class="col-md-3"><label class="form-label small">Code *</label><input type="text" name="currency_code" class="form-control" value="{{ $settings['currency_code'] ?? 'SAR' }}" required></div>
                    <div class="col-md-3"><label class="form-label small">Timezone *</label><input type="text" name="timezone" class="form-control" value="{{ $settings['timezone'] ?? 'Asia/Riyadh' }}" required></div>
                    <div class="col-md-3"><label class="form-label small">Guest Rating</label><input type="number" step="0.1" min="1" max="5" name="guest_rating" class="form-control" value="{{ $settings['guest_rating'] ?? '4.8' }}" required></div>
                    <input type="hidden" name="date_format" value="{{ $settings['date_format'] ?? 'd-m-Y' }}">
                    <div class="col-md-6"><label class="form-label small">Upload Logo</label><input type="file" name="logo" class="form-control" accept="image/*"></div>
                    <div class="col-md-6"><label class="form-label small">Dashboard Promo Photo</label><input type="file" name="promo_image" class="form-control" accept="image/*"></div>
                    <div class="col-md-4"><label class="form-label small">Promo Title</label><input type="text" name="promo_title" class="form-control" value="{{ $settings['promo_title'] ?? '' }}"></div>
                    <div class="col-md-4"><label class="form-label small">Promo Description</label><input type="text" name="promo_description" class="form-control" value="{{ $settings['promo_description'] ?? '' }}"></div>
                    <div class="col-md-4"><label class="form-label small">Promo Badge</label><input type="text" name="promo_badge_text" class="form-control" value="{{ $settings['promo_badge_text'] ?? '' }}"></div>
                </div>
            </div>
        </div>

        <!-- Financial, Booking, Invoice & Police -->
        <div class="col-lg-6">
            <div class="gh-card p-3 p-md-4 mb-3">
                <div class="gh-section-heading mb-3">
                    <i class="fa-solid fa-coins" aria-hidden="true"></i>
                    <span>Financial &amp; Booking Settings</span>
                </div>
                <div class="row g-2">
                    <div class="col-md-3"><label class="form-label small">Tax / GST %</label><input type="number" step="0.01" name="tax_percentage" class="form-control" value="{{ $settings['tax_percentage'] ?? 0 }}" required></div>
                    <div class="col-md-3"><label class="form-label small">Default Price</label><input type="number" step="0.01" name="default_room_price" class="form-control" value="{{ $settings['default_room_price'] ?? 5000 }}" required></div>
                    <div class="col-md-3"><label class="form-label small">Extra Bed Fee</label><input type="number" step="0.01" name="extra_bed_default_charge" class="form-control" value="{{ $settings['extra_bed_default_charge'] ?? 1500 }}" required></div>
                    <div class="col-md-3"><label class="form-label small">Late Check-Out</label><input type="number" step="0.01" name="late_checkout_charge" class="form-control" value="{{ $settings['late_checkout_charge'] ?? 1500 }}" required></div>
                    <div class="col-md-4"><label class="form-label small">Booking Prefix</label><input type="text" name="booking_prefix" class="form-control" value="{{ $settings['booking_prefix'] ?? 'BK-' }}" required></div>
                    <div class="col-md-4"><label class="form-label small">Invoice Prefix</label><input type="text" name="invoice_prefix" class="form-control" value="{{ $settings['invoice_prefix'] ?? 'INV-' }}" required></div>
                    <div class="col-md-4"><label class="form-label small">Receipt Prefix</label><input type="text" name="receipt_prefix" class="form-control" value="{{ $settings['receipt_prefix'] ?? 'RCP-' }}" required></div>
                    <div class="col-md-6"><label class="form-label small">Default Check-In Time</label><input type="time" name="default_checkin_time" class="form-control" value="{{ $settings['default_checkin_time'] ?? '14:00' }}" required></div>
                    <div class="col-md-6"><label class="form-label small">Default Check-Out Time</label><input type="time" name="default_checkout_time" class="form-control" value="{{ $settings['default_checkout_time'] ?? '12:00' }}" required></div>
                    <div class="col-12"><label class="form-label small">Invoice Footer Note</label><input type="text" name="invoice_footer_note" class="form-control" value="{{ $settings['invoice_footer_note'] ?? '' }}"></div>
                </div>
            </div>

            <div class="gh-card p-3 p-md-4">
                <div class="gh-section-heading mb-3">
                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                    <span>Police Guest Report Columns</span>
                </div>
                <div class="mb-2"><label class="form-label small">Relevant Police Station Name</label><input type="text" name="police_station_name" class="form-control" value="{{ $settings['police_station_name'] ?? '' }}"></div>
                <div class="row g-1 small">
                    @php
                        $allCols = [
                            'booking_number' => 'Booking ID',
                            'guest_name' => 'Guest Name',
                            'father_husband_name' => 'Father / Husband Name',
                            'cnic' => 'CNIC Number',
                            'phone' => 'Phone Number',
                            'address' => 'Permanent Address',
                            'nationality' => 'Nationality',
                            'passport_number' => 'Passport No.',
                            'room_number' => 'Room Number',
                            'check_in_date' => 'Check-In Date',
                            'check_out_date' => 'Check-Out Date',
                        ];
                    @endphp
                    @foreach($allCols as $colKey => $colLabel)
                        <div class="col-6 col-md-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="police_report_columns[]" value="{{ $colKey }}" id="pc_{{ $colKey }}" {{ in_array($colKey, $policeColumns) ? 'checked' : '' }}>
                                <label class="form-check-label" for="pc_{{ $colKey }}">{{ $colLabel }}</label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="mt-3 text-end">
        <button type="submit" class="btn btn-hotel btn-lg px-4"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Save All Settings</button>
    </div>
</form>

<!-- Recent Activity Logs -->
<div class="gh-card mt-4">
    <div class="gh-card-header">
        <h6 class="gh-card-title">
            <span class="gh-card-icon"><i class="fa-solid fa-list-check" aria-hidden="true"></i></span>
            <span>System Security &amp; Activity Logs</span>
        </h6>
    </div>
    <div class="table-responsive">
        <table class="table gh-table table-sm">
            <thead><tr><th>Time</th><th>User</th><th>Module</th><th>Action</th><th>Description</th><th>IP</th></tr></thead>
            <tbody>
            @foreach($activityLogs as $log)
                <tr>
                    <td>{{ $log->created_at?->format('d-m-Y h:i A') }}</td>
                    <td>{{ $log->user?->name ?? 'System' }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $log->module }}</span></td>
                    <td>{{ $log->action }}</td>
                    <td>{{ $log->description }}</td>
                    <td class="text-muted small">{{ $log->ip_address }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
