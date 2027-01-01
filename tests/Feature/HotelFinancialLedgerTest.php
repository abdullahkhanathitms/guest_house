<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Hotel;
use App\Models\LedgerAccount;
use App\Models\LedgerEntry;
use App\Models\LedgerEntryHistory;
use App\Models\Role;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Database\Seeders\ExpenseCategorySeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HotelFinancialLedgerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RolePermissionSeeder::class,
            SettingSeeder::class,
            ExpenseCategorySeeder::class,
        ]);
    }

    public function test_al_islam_tr_pdf_sample_ledger_reconciles_to_exact_grand_totals(): void
    {
        $admin = User::where('email', 'admin@guest.com')->firstOrFail();
        $this->actingAs($admin);

        // Create the 4 hotels from AL ISLAM 30-12-26.pdf
        foreach (['DAR AYESHA', 'MARKAZ QUBA', 'WASSAM MADINA', 'NUZUL HAMEED'] as $hotelName) {
            $this->post('/hotels', [
                'name' => $hotelName,
                'status' => 'active',
            ])->assertRedirect();
        }

        $hotels = Hotel::pluck('id', 'name');
        $account = LedgerAccount::where('name', 'AL ISLAM TR')->firstOrFail();
        $this->assertEquals('0.00', $account->opening_balance);

        // Enter the 12 bookings + 1 independent payment receipt in exact PDF sequence
        $bookingRows = [
            ['2026-11-24', 'ABUBAKAR', '14307', 'DAR AYESHA', '2026-11-24', '2026-11-30', '2 ROOM', 2, 60, 0],
            ['2026-11-29', 'ONE FEMAIL', '653158', 'DAR AYESHA', '2026-11-29', '2026-12-06', '1 PEX', 1, 12, 0],
            ['2026-12-01', 'ASIA BIBI', 'ISL 56895', 'MARKAZ QUBA', '2026-12-01', '2026-12-15', '5 ROOM', 5, 70, 0],
            ['2026-12-06', 'UMER FAROOQ', 'NST 145868', 'DAR AYESHA', '2026-12-06', '2026-12-14', '7 PEX', 7, 12, 0],
            ['2026-12-08', 'ALLAH YAAR', 'NST09687', 'DAR AYESHA', '2026-12-08', '2026-12-12', '7 PEX', 7, 12, 0],
            ['2026-12-10', 'MR ZESHAN', 'NST 128972', 'DAR AYESHA', '2026-12-10', '2026-12-16', '3 PEX', 3, 12, 0],
        ];

        foreach ($bookingRows as [$date, $desc, $voucher, $hotel, $in, $out, $roomInfo, $persons, $rate, $paid]) {
            $this->post('/bookings', [
                'guest_mode' => 'existing',
                'haji_name_description' => $desc,
                'ledger_account_id' => $account->id,
                'voucher_number' => $voucher,
                'hotel_id' => $hotels[$hotel],
                'booking_type' => 'advance',
                'booking_date' => $date,
                'check_in_date' => $in,
                'check_out_date' => $out,
                'room_info' => $roomInfo,
                'persons' => $persons,
                'pricing_mode' => 'per_person',
                'room_price_per_night' => $rate,
                'advance_payment' => $paid,
            ])->assertRedirect();
        }

        // Row 7: Independent payment entry dated 08-Dec-26 posted after 10-Dec-26
        $this->post('/ledger/entries', [
            'ledger_account_id' => $account->id,
            'entry_type' => 'payment',
            'entry_date' => '2026-12-08',
            'description' => 'REVEIVED IN ABDUL REHMAN MEEZAN',
            'amount_received' => 5000,
            'receivable_amount' => 0,
            'nights' => 0,
            'payment_method' => 'bank_transfer',
        ])->assertRedirect();

        // Rows 8..13
        $remainingRows = [
            ['2026-12-15', 'M HAMZA NST 45971 (09875) (123)', 'NST 122594', 'DAR AYESHA', '2026-12-15', '2026-12-21', '9 PEX', 9, 12, 0],
            ['2026-12-22', 'MRS PARWEEN', 'NST 14657', 'DAR AYESHA', '2026-12-22', '2026-12-29', '3 PEX', 3, 12, 0],
            ['2026-12-27', '1 PEX', null, 'MARKAZ QUBA', '2026-12-27', '2026-12-31', '1 PEX', 1, 12, 0],
            ['2026-12-28', '4 QUAD CASH', null, 'WASSAM MADINA', '2026-12-28', '2026-12-30', '4 ROOM', 4, 130, 1040],
            ['2026-12-30', '4 QUAD CASH', null, 'NUZUL HAMEED', '2026-12-30', '2027-01-03', '4 ROOM', 4, 130, 2080],
            ['2026-12-30', '7 PEX', 'NST-09687', 'DAR AYESHA', '2026-12-30', '2027-01-04', '7 PEX', 7, 12, 0],
        ];

        foreach ($remainingRows as [$date, $desc, $voucher, $hotel, $in, $out, $roomInfo, $persons, $rate, $paid]) {
            $this->post('/bookings', [
                'guest_mode' => 'existing',
                'haji_name_description' => $desc,
                'ledger_account_id' => $account->id,
                'voucher_number' => $voucher,
                'hotel_id' => $hotels[$hotel],
                'booking_type' => 'advance',
                'booking_date' => $date,
                'check_in_date' => $in,
                'check_out_date' => $out,
                'room_info' => $roomInfo,
                'persons' => $persons,
                'pricing_mode' => 'per_person',
                'room_price_per_night' => $rate,
                'advance_payment' => $paid,
            ])->assertRedirect();
        }

        // Verify exact running balances row-by-row
        $expectedBalances = [
            720.00,
            804.00,
            5704.00,
            6376.00,
            6712.00,
            6928.00,
            1928.00,
            2576.00,
            2828.00,
            2876.00,
            2876.00,
            2876.00,
            3296.00,
        ];

        $entries = LedgerEntry::where('ledger_account_id', $account->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $this->assertCount(13, $entries);
        foreach ($entries as $idx => $entry) {
            $this->assertEquals(
                number_format($expectedBalances[$idx], 2, '.', ''),
                $entry->running_balance,
                "Row {$idx} ({$entry->description}) running balance mismatch"
            );
        }

        // Verify exact PDF Grand Totals (SAR 8,120.00 / SAR 11,416.00 / SAR 3,296.00)
        $this->assertEquals(8120.00, round((float) $entries->sum('amount_received'), 2));
        $this->assertEquals(11416.00, round((float) $entries->sum('receivable_amount'), 2));
        $this->assertEquals(3296.00, $account->fresh()->current_net_balance);

        // Verify Ledger UI, Print, PDF, and Excel exports render exact formatted totals
        $this->get('/ledger?account_id='.$account->id)
            ->assertOk()
            ->assertSee('AL ISLAM TR')
            ->assertSee('24-Nov-26')
            ->assertSee('SAR 8,120.00')
            ->assertSee('SAR 11,416.00')
            ->assertSee('SAR 3,296.00');

        $this->get('/ledger/print?account_id='.$account->id)
            ->assertOk()
            ->assertSee('AL ISLAM TR')
            ->assertSee('SAR 8,120.00')
            ->assertSee('SAR 11,416.00')
            ->assertSee('SAR 3,296.00');

        $pdfResponse = $this->get('/ledger/pdf?account_id='.$account->id);
        $pdfResponse->assertOk();
        $this->assertStringStartsWith('%PDF', $pdfResponse->getContent());

        $this->get('/ledger/excel?account_id='.$account->id)->assertOk();

        // Date-range filter from 15-Dec-26 to 31-Dec-26 should bring forward SAR 1,928.00
        $this->get('/ledger?account_id='.$account->id.'&from_date=2026-12-15&to_date=2026-12-31')
            ->assertOk()
            ->assertSee('SAR 1,928.00')
            ->assertSee('SAR 3,296.00');

        // Dashboard reflects real totals
        $this->get('/')
            ->assertOk()
            ->assertSee('SAR 8,120.00')
            ->assertSee('SAR 11,416.00')
            ->assertSee('SAR 3,296.00');
    }

    public function test_booking_edit_syncs_ledger_and_preserves_audit_history(): void
    {
        $admin = User::where('email', 'admin@guest.com')->firstOrFail();
        $this->actingAs($admin);

        $hotel = Hotel::create([
            'hotel_code' => 'HTL-2001',
            'name' => 'DAR AYESHA',
            'status' => 'active',
        ]);

        $this->post('/bookings', [
            'guest_mode' => 'existing',
            'haji_name_description' => 'ABUBAKAR',
            'voucher_number' => '14307',
            'hotel_id' => $hotel->id,
            'booking_type' => 'advance',
            'booking_date' => '2026-11-24',
            'check_in_date' => '2026-11-24',
            'check_out_date' => '2026-11-30',
            'room_info' => '2 ROOM',
            'persons' => 2,
            'pricing_mode' => 'per_person',
            'room_price_per_night' => 60,
            'advance_payment' => 0,
        ])->assertRedirect();

        $booking = Booking::firstOrFail();
        $this->assertEquals('720.00', $booking->total_amount);

        // Update booking rate from 60 to 70 -> Receivable becomes 2 * 6 * 70 = 840.00
        $this->put("/bookings/{$booking->id}", [
            'booking_date' => '2026-11-24',
            'voucher_number' => '14307',
            'haji_name_description' => 'ABUBAKAR',
            'hotel_id' => $hotel->id,
            'ledger_account_id' => $booking->ledger_account_id,
            'room_info' => '2 ROOM',
            'check_in_date' => '2026-11-24',
            'check_out_date' => '2026-11-30',
            'persons' => 2,
            'pricing_mode' => 'per_person',
            'room_price_per_night' => 70,
            'change_reason' => 'Rate revised by client',
        ])->assertRedirect();

        $this->assertEquals('840.00', $booking->fresh()->total_amount);
        $entry = LedgerEntry::where('booking_id', $booking->id)->firstOrFail();
        $this->assertEquals('840.00', $entry->receivable_amount);
        $this->assertEquals('840.00', $entry->running_balance);

        // Immutable audit trail created
        $this->assertTrue(
            LedgerEntryHistory::where('booking_id', $booking->id)
                ->where('action', 'updated')
                ->where('change_reason', 'Rate revised by client')
                ->exists()
        );

        // Safe delete guard: Hotel with linked room/booking cannot be deleted
        $this->delete("/hotels/{$hotel->id}")->assertSessionHas('error');
    }

    public function test_hotel_rooms_allow_duplicate_room_numbers_across_hotels_and_rbac_protects_ledger(): void
    {
        $admin = User::where('email', 'admin@guest.com')->firstOrFail();
        $this->actingAs($admin);

        $h1 = Hotel::create(['hotel_code' => 'HTL-3001', 'name' => 'Hotel One', 'status' => 'active']);
        $h2 = Hotel::create(['hotel_code' => 'HTL-3002', 'name' => 'Hotel Two', 'status' => 'active']);
        $type = RoomType::firstOrFail();

        $this->post('/rooms', [
            'hotel_id' => $h1->id,
            'room_number' => '101',
            'room_name' => 'Suite 101',
            'room_info' => '2 ROOM',
            'room_type_id' => $type->id,
            'floor' => '1st',
            'capacity' => 2,
            'num_beds' => 2,
            'extra_bed_price' => 0,
            'regular_price' => 120,
            'status' => 'available',
            'cleaning_status' => 'clean',
        ])->assertRedirect();

        $this->post('/rooms', [
            'hotel_id' => $h2->id,
            'room_number' => '101',
            'room_name' => 'Suite 101',
            'room_info' => '4 ROOM',
            'room_type_id' => $type->id,
            'floor' => '1st',
            'capacity' => 4,
            'num_beds' => 4,
            'extra_bed_price' => 0,
            'regular_price' => 130,
            'status' => 'available',
            'cleaning_status' => 'clean',
        ])->assertRedirect();

        $this->assertEquals(2, Room::where('room_number', '101')->count());

        // Receptionist can view ledger, cannot mutate ledger
        $receptionRole = Role::where('slug', 'receptionist')->firstOrFail();
        $receptionist = User::create([
            'name' => 'Front Desk',
            'username' => 'front_desk',
            'email' => 'frontdesk@hotel.com',
            'password' => bcrypt('Secret123'),
            'is_active' => true,
        ]);
        $receptionist->roles()->sync([$receptionRole->id]);

        $this->actingAs($receptionist);
        $this->get('/ledger')->assertOk();
        $this->post('/ledger/entries', [
            'ledger_account_id' => LedgerAccount::firstOrFail()->id,
            'entry_type' => 'payment',
            'entry_date' => '2026-12-10',
            'description' => 'Unauthorized',
            'amount_received' => 100,
        ])->assertForbidden();
    }

    public function test_ledger_entry_edit_reorder_delete_and_opening_balance_recalculate_accurately(): void
    {
        $admin = User::where('email', 'admin@guest.com')->firstOrFail();
        $this->actingAs($admin);

        $account = LedgerAccount::where('name', 'AL ISLAM TR')->firstOrFail();
        $hotel = Hotel::create(['hotel_code' => 'HTL-4001', 'name' => 'DAR AYESHA', 'status' => 'active']);

        // Update opening balance to SAR 500.00
        $this->put("/ledger/accounts/{$account->id}", [
            'name' => 'AL ISLAM TR',
            'account_type' => 'client',
            'opening_balance_date' => '2026-07-01',
            'opening_balance' => 500,
            'currency_code' => 'SAR',
            'is_default' => 1,
        ])->assertRedirect();

        // Add charge entry SAR 720.00 -> Net Balance = 1220.00
        $this->post('/ledger/entries', [
            'ledger_account_id' => $account->id,
            'entry_type' => 'booking',
            'entry_date' => '2026-11-24',
            'description' => 'ABUBAKAR',
            'hotel_id' => $hotel->id,
            'room_info' => '2 ROOM',
            'persons' => 2,
            'nights' => 6,
            'rate' => 60,
            'amount_received' => 0,
            'receivable_amount' => 720,
        ])->assertRedirect();

        // Add payment entry SAR 1500.00 -> Net Balance = -280.00 (Payable)
        $this->post('/ledger/entries', [
            'ledger_account_id' => $account->id,
            'entry_type' => 'payment',
            'entry_date' => '2026-12-01',
            'description' => 'ADVANCE RECEIPT',
            'amount_received' => 1500,
            'receivable_amount' => 0,
            'nights' => 0,
        ])->assertRedirect();

        $entries = LedgerEntry::where('ledger_account_id', $account->id)->orderBy('sort_order')->get();
        $this->assertEquals('1220.00', $entries[0]->running_balance);
        $this->assertEquals('-280.00', $entries[1]->running_balance);

        // Move payment up -> running balances recalculate: (500 - 1500 = -1000), (-1000 + 720 = -280)
        $this->post("/ledger/entries/{$entries[1]->id}/move", ['direction' => 'up'])->assertRedirect();
        $reordered = LedgerEntry::where('ledger_account_id', $account->id)->orderBy('sort_order')->get();
        $this->assertEquals('-1000.00', $reordered[0]->running_balance);
        $this->assertEquals('-280.00', $reordered[1]->running_balance);

        // Delete payment entry -> Net Balance returns to 500 + 720 = 1220.00
        $this->delete("/ledger/entries/{$reordered[0]->id}")->assertRedirect();
        $this->assertEquals(1220.00, $account->fresh()->current_net_balance);

        // Create and safely delete unused hotel & guest
        $this->post('/hotels', ['name' => 'Temp Hotel', 'status' => 'active'])->assertRedirect();
        $tempHotel = Hotel::where('name', 'Temp Hotel')->firstOrFail();
        $this->get('/hotels')->assertOk()->assertSee('Temp Hotel');
        $this->get("/hotels/{$tempHotel->id}")->assertOk();
        $this->put("/hotels/{$tempHotel->id}", ['name' => 'Temp Hotel Updated', 'status' => 'maintenance'])->assertRedirect();
        $this->delete("/hotels/{$tempHotel->id}")->assertRedirect('/hotels');
        $this->assertSoftDeleted('hotels', ['id' => $tempHotel->id]);
    }
}
