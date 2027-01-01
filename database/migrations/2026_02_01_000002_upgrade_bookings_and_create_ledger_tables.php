<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledger_accounts', function (Blueprint $table): void {
            $table->id();
            $table->string('account_code', 30)->unique();
            $table->string('name')->index();
            $table->string('account_type', 30)->default('client');
            $table->string('contact_person')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->date('opening_balance_date')->nullable();
            $table->decimal('opening_balance', 14, 2)->default(0);
            $table->string('currency_code', 10)->default('SAR');
            $table->text('notes')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropForeign(['room_id']);
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->unsignedBigInteger('room_id')->nullable()->change();
            $table->foreign('room_id')->references('id')->on('rooms')->nullOnDelete();

            $table->foreignId('hotel_id')->nullable()->after('guest_id')->constrained('hotels')->nullOnDelete();
            $table->foreignId('ledger_account_id')->nullable()->after('hotel_id')->constrained('ledger_accounts')->nullOnDelete();
            $table->string('voucher_number', 80)->nullable()->index()->after('booking_number');
            $table->string('haji_name_description')->nullable()->index()->after('guest_id');
            $table->string('room_info', 120)->nullable()->after('room_id');
            $table->unsignedInteger('persons')->default(1)->after('nights');
            $table->string('pricing_mode', 20)->default('per_room')->after('persons');
            $table->decimal('manual_receivable_override', 12, 2)->nullable()->after('total_amount');
            $table->text('remarks')->nullable()->after('notes');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->foreignId('hotel_id')->nullable()->after('booking_id')->constrained('hotels')->nullOnDelete();
            $table->foreignId('ledger_account_id')->nullable()->after('hotel_id')->constrained('ledger_accounts')->nullOnDelete();
            $table->string('voucher_number', 80)->nullable()->after('reference_number');
        });

        Schema::create('ledger_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ledger_account_id')->constrained('ledger_accounts')->cascadeOnDelete();
            $table->string('entry_type', 30)->default('booking')->index();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->foreignId('guest_id')->nullable()->constrained('guests')->nullOnDelete();
            $table->foreignId('hotel_id')->nullable()->constrained('hotels')->nullOnDelete();
            $table->date('entry_date')->index();
            $table->string('description');
            $table->string('voucher_number', 80)->nullable()->index();
            $table->string('hotel_name')->nullable();
            $table->date('check_in_date')->nullable();
            $table->date('check_out_date')->nullable();
            $table->string('room_info', 120)->nullable();
            $table->unsignedInteger('persons')->nullable();
            $table->unsignedInteger('nights')->nullable();
            $table->decimal('rate', 12, 2)->nullable();
            $table->decimal('amount_received', 14, 2)->default(0);
            $table->decimal('receivable_amount', 14, 2)->default(0);
            $table->decimal('running_balance', 14, 2)->default(0);
            $table->text('remarks')->nullable();
            $table->string('payment_method', 40)->nullable();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('ledger_entry_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ledger_account_id')->nullable()->constrained('ledger_accounts')->nullOnDelete();
            $table->foreignId('ledger_entry_id')->nullable()->constrained('ledger_entries')->nullOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->string('action', 40);
            $table->json('previous_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('change_reason')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Backfill existing bookings safely without altering existing amounts
        $defaultHotelId = DB::table('hotels')->where('is_default', true)->value('id');
        foreach (DB::table('bookings')->get() as $booking) {
            $room = $booking->room_id ? DB::table('rooms')->where('id', $booking->room_id)->first() : null;
            $guest = $booking->guest_id ? DB::table('guests')->where('id', $booking->guest_id)->first() : null;
            DB::table('bookings')->where('id', $booking->id)->update([
                'hotel_id' => $room?->hotel_id ?? $defaultHotelId,
                'haji_name_description' => $guest?->full_name,
                'room_info' => $room?->room_info ?: ($room ? "Room {$room->room_number}" : null),
                'persons' => max(1, ((int) $booking->adults) + ((int) $booking->children)),
                'remarks' => $booking->notes,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_entry_histories');
        Schema::dropIfExists('ledger_entries');

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('hotel_id');
            $table->dropConstrainedForeignId('ledger_account_id');
            $table->dropColumn('voucher_number');
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('hotel_id');
            $table->dropConstrainedForeignId('ledger_account_id');
            $table->dropColumn([
                'voucher_number',
                'haji_name_description',
                'room_info',
                'persons',
                'pricing_mode',
                'manual_receivable_override',
                'remarks',
            ]);
        });

        Schema::dropIfExists('ledger_accounts');
    }
};
