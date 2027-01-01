<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CashSession;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Guest;
use App\Models\Payment;
use App\Models\Role;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Staff;
use App\Models\User;
use Database\Seeders\ExpenseCategorySeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

class GuestHouseSystemTest extends TestCase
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

    public function test_login_and_rbac_permissions_work_correctly(): void
    {
        $this->get('/')->assertRedirect('/login');

        // Login with admin@guest.com / password
        $this->post('/login', [
            'login' => 'admin@guest.com',
            'password' => 'password',
        ])->assertRedirect('/');
        $this->get('/settings')->assertOk();
        $this->post('/logout')->assertRedirect('/login');

        // Create a receptionist user to verify RBAC enforcement
        $receptionRole = Role::where('slug', 'receptionist')->firstOrFail();
        $receptionist = User::create([
            'name' => 'Test Reception',
            'username' => 'reception_test',
            'email' => 'reception.test@guest.com',
            'password' => bcrypt('Secret123'),
            'is_active' => true,
        ]);
        $receptionist->roles()->sync([$receptionRole->id]);

        $this->post('/login', [
            'login' => 'reception_test',
            'password' => 'Secret123',
        ])->assertRedirect('/');

        $this->get('/')->assertOk();
        $this->get('/bookings')->assertOk();
        $this->get('/reports/police')->assertOk();

        // Receptionist should not access Settings or Users
        $this->get('/settings')->assertForbidden();
        $this->get('/users')->assertForbidden();
    }

    public function test_dashboard_and_sales_overview_ajax_render_real_data(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin);

        $this->get('/')
            ->assertOk()
            ->assertSee('Hotel Management System')
            ->assertSee('Sales Overview')
            ->assertSee('Room Occupancy Overview')
            ->assertSee('Quick Actions')
            ->assertSee('Recent Bookings')
            ->assertSee('Recent Financial Ledger Transactions');

        foreach ([7, 30, 90] as $range) {
            $this->getJson("/dashboard/sales-overview?range={$range}")
                ->assertOk()
                ->assertJsonStructure(['labels', 'values']);
        }
    }

    public function test_booking_lifecycle_prevents_overlap_and_updates_room_and_cash(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin);

        $type = RoomType::create([
            'name' => 'Deluxe',
            'slug' => 'deluxe',
            'base_price' => 6000,
            'default_capacity' => 2,
        ]);

        $room = Room::create([
            'room_number' => '101',
            'room_name' => 'Deluxe 101',
            'room_type_id' => $type->id,
            'floor' => '1st',
            'capacity' => 2,
            'num_beds' => 1,
            'regular_price' => 6000,
            'extra_bed_price' => 1000,
            'status' => 'available',
            'cleaning_status' => 'clean',
        ]);

        $room2 = Room::create([
            'room_number' => '102',
            'room_name' => 'Deluxe 102',
            'room_type_id' => $type->id,
            'floor' => '1st',
            'capacity' => 2,
            'num_beds' => 1,
            'regular_price' => 6000,
            'extra_bed_price' => 1000,
            'status' => 'available',
            'cleaning_status' => 'clean',
        ]);

        $guest = Guest::create([
            'guest_code' => 'GST-1001',
            'full_name' => 'Ahmed Khan',
            'cnic' => '44103-1111111-1',
            'phone' => '0300-1234567',
            'country' => 'Pakistan',
            'nationality' => 'Pakistani',
            'guest_type' => 'local',
        ]);

        // Open daily cash session
        $this->post('/cash-management/open', [
            'opening_cash' => 5000,
            'session_date' => now()->toDateString(),
        ])->assertRedirect('/cash-management');

        $idempotencyKey = (string) Str::uuid();
        $checkIn = now()->toDateString();
        $checkOut = now()->addDays(2)->toDateString();

        // Create booking for 2 nights @ 6000 = 12000, discount 1000 => 11000, advance cash 4000 => balance 7000
        $this->post('/bookings', [
            'guest_mode' => 'existing',
            'guest_id' => $guest->id,
            'booking_type' => 'advance',
            'booking_date' => $checkIn,
            'room_id' => $room->id,
            'check_in_date' => $checkIn,
            'check_out_date' => $checkOut,
            'adults' => 2,
            'children' => 0,
            'room_price_per_night' => 6000,
            'extra_beds' => 0,
            'extra_bed_charges' => 0,
            'discount_amount' => 1000,
            'tax_percentage' => 0,
            'advance_payment' => 4000,
            'payment_method' => 'cash',
            'idempotency_key' => $idempotencyKey,
        ])->assertRedirect();

        $booking = Booking::firstOrFail();
        $this->assertEquals(2, $booking->nights);
        $this->assertEquals('12000.00', $booking->room_rent_total);
        $this->assertEquals('11000.00', $booking->total_amount);
        $this->assertEquals('4000.00', $booking->paid_amount);
        $this->assertEquals('7000.00', $booking->balance_amount);

        // Cash session updated
        $session = CashSession::firstOrFail();
        $this->assertEquals('4000.00', $session->total_cash_received);
        $this->assertEquals('9000.00', $session->expected_closing_cash);

        // Prevent double-booking overlapping dates on same room
        $this->post('/bookings', [
            'guest_mode' => 'existing',
            'guest_id' => $guest->id,
            'booking_type' => 'advance',
            'booking_date' => $checkIn,
            'room_id' => $room->id,
            'check_in_date' => now()->addDay()->toDateString(),
            'check_out_date' => now()->addDays(3)->toDateString(),
            'adults' => 1,
            'room_price_per_night' => 6000,
        ])->assertSessionHasErrors('room_id');

        // Prevent deleting room with linked booking
        $this->delete("/rooms/{$room->id}")->assertSessionHas('error');

        // Check-In updates room status to occupied
        $this->post("/bookings/{$booking->id}/check-in")->assertRedirect();
        $this->assertEquals('occupied', $room->fresh()->status);

        // Generate invoice
        $this->post("/invoices/generate/{$booking->id}")->assertRedirect();
        $booking->refresh();
        $this->assertNotNull($booking->invoice);
        $this->get("/invoices/{$booking->invoice->id}/pdf")->assertOk();

        // Duplicate payment idempotency test
        $payKey = (string) Str::uuid();
        $this->post('/payments', [
            'booking_id' => $booking->id,
            'amount' => 7000,
            'payment_type' => 'full',
            'payment_method' => 'cash',
            'idempotency_key' => $payKey,
        ])->assertRedirect();
        $this->post('/payments', [
            'booking_id' => $booking->id,
            'amount' => 7000,
            'payment_type' => 'full',
            'payment_method' => 'cash',
            'idempotency_key' => $payKey,
        ])->assertRedirect();

        $this->assertEquals(1, Payment::where('idempotency_key', $payKey)->count());
        $this->assertEquals('0.00', $booking->fresh()->balance_amount);

        // Check-Out updates room to cleaning / dirty
        $this->post("/bookings/{$booking->id}/check-out", ['late_checkout_charge' => 0])->assertRedirect();
        $this->assertEquals('checked_out', $booking->fresh()->status);
        $this->assertEquals('cleaning', $room->fresh()->status);
        $this->assertEquals('dirty', $room->fresh()->cleaning_status);

        // Can delete unused room2
        $this->delete("/rooms/{$room2->id}")->assertRedirect('/rooms');
    }

    public function test_expenses_staff_salaries_cash_closing_and_reports_integrate(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin);

        // Open cash session with 10000
        $this->post('/cash-management/open', [
            'opening_cash' => 10000,
            'session_date' => now()->toDateString(),
        ])->assertRedirect();

        // Duplicate open session same day blocked
        $this->post('/cash-management/open', [
            'opening_cash' => 5000,
            'session_date' => now()->toDateString(),
        ])->assertSessionHasErrors('session_date');

        $foodCat = ExpenseCategory::where('slug', 'food-expenses')->firstOrFail();

        // Record cash expense of 1500
        $this->post('/expenses', [
            'expense_date' => now()->toDateString(),
            'expense_category_id' => $foodCat->id,
            'title' => 'Breakfast Supplies',
            'amount' => 1500,
            'payment_method' => 'cash',
        ])->assertRedirect();

        // Create staff and pay salary via cash (3000) -> auto creates expense & cash out
        $staff = Staff::create([
            'employee_code' => 'EMP-1001',
            'full_name' => 'Kamran Ali',
            'phone' => '0300-5555555',
            'designation' => 'Manager',
            'joining_date' => now()->subMonth()->toDateString(),
            'base_salary' => 30000,
            'status' => 'active',
        ]);

        $this->post('/staff/salaries/pay', [
            'staff_id' => $staff->id,
            'payment_date' => now()->toDateString(),
            'payment_type' => 'advance',
            'amount' => 3000,
            'payment_method' => 'cash',
        ])->assertRedirect();

        $this->assertEquals(2, Expense::count());

        $session = CashSession::firstOrFail();
        $this->assertEquals('4500.00', $session->total_cash_expenses);
        $this->assertEquals('5500.00', $session->expected_closing_cash);

        // Close session with actual 5400 => diff -100
        $this->post("/cash-management/{$session->id}/close", [
            'actual_closing_cash' => 5400,
        ])->assertRedirect();

        $session->refresh();
        $this->assertEquals('closed', $session->status);
        $this->assertEquals('-100.00', $session->cash_difference);

        // Verify reports & exports render cleanly
        $this->get('/reports')->assertOk();
        $this->get('/reports?type=expenses')->assertOk();
        $this->get('/reports?type=cash')->assertOk();
        $this->get('/reports/pdf')->assertOk();
        $this->get('/reports/excel')->assertOk();
        $this->get('/reports/police')->assertOk();
        $this->get('/reports/police/pdf')->assertOk();
        $this->get('/reports/police/excel')->assertOk();
    }

    public function test_guest_documents_and_settings_and_attendance_work(): void
    {
        $admin = User::where('email', 'admin@guest.com')->firstOrFail();
        $accountantRole = Role::where('slug', 'accountant')->firstOrFail();
        $accountant = User::create([
            'name' => 'Test Accountant',
            'username' => 'accountant_test',
            'email' => 'accountant.test@guest.com',
            'password' => bcrypt('Secret123'),
            'is_active' => true,
        ]);
        $accountant->roles()->sync([$accountantRole->id]);

        $this->actingAs($admin);

        // Register guest with secure file upload
        $fakeFile = UploadedFile::fake()->image('cnic.jpg');
        $this->post('/guests', [
            'full_name' => 'Bilal Raza',
            'phone' => '0311-2233445',
            'cnic' => '42101-9988776-1',
            'country' => 'Pakistan',
            'nationality' => 'Pakistani',
            'guest_type' => 'local',
            'cnic_front' => $fakeFile,
        ])->assertRedirect();

        $guest = Guest::where('full_name', 'Bilal Raza')->firstOrFail();
        $this->get("/guests/{$guest->id}/documents/cnic_front")->assertOk();

        // Accountant lacks guests.documents.view permission -> 403
        $this->actingAs($accountant);
        $this->get("/guests/{$guest->id}/documents/cnic_front")->assertForbidden();

        // Admin updates guest house settings -> reflected dynamically
        $this->actingAs($admin);
        $this->put('/settings', [
            'guest_house_name' => 'Karista Executive Residency',
            'guest_house_subtitle' => 'Management System',
            'guest_house_address' => 'Mirpurkhas, Sindh',
            'currency_symbol' => 'Rs.',
            'currency_code' => 'PKR',
            'timezone' => 'Asia/Karachi',
            'date_format' => 'd-m-Y',
            'guest_rating' => 4.9,
            'tax_percentage' => 5,
            'default_room_price' => 5500,
            'extra_bed_default_charge' => 1500,
            'late_checkout_charge' => 1500,
            'default_checkin_time' => '14:00',
            'default_checkout_time' => '12:00',
            'booking_prefix' => 'BK-',
            'invoice_prefix' => 'INV-',
            'receipt_prefix' => 'RCP-',
        ])->assertRedirect();

        $this->get('/')->assertOk()->assertSee('Karista Executive Residency');

        // Staff attendance & salary generation
        $staff = Staff::create([
            'employee_code' => 'EMP-2001',
            'full_name' => 'Rashid Ali',
            'phone' => '0300-7778889',
            'designation' => 'Attendant',
            'joining_date' => now()->subMonth()->toDateString(),
            'base_salary' => 24000,
            'status' => 'active',
        ]);

        $this->post('/staff/attendance', [
            'attendance_date' => now()->toDateString(),
            'records' => [
                $staff->id => ['status' => 'present', 'check_in_time' => '08:00', 'check_out_time' => '17:00'],
            ],
        ])->assertRedirect();

        $this->post('/staff/salaries/generate', [
            'salary_month' => now()->format('Y-m'),
        ])->assertRedirect();

        $this->assertDatabaseHas('salaries', [
            'staff_id' => $staff->id,
            'salary_month' => now()->format('Y-m'),
            'net_salary' => 24000,
        ]);
    }
}
