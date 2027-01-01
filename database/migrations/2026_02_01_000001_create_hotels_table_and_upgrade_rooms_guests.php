<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hotels', function (Blueprint $table): void {
            $table->id();
            $table->string('hotel_code', 30)->unique();
            $table->string('name')->index();
            $table->text('address')->nullable();
            $table->string('contact_person')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->text('remarks')->nullable();
            $table->boolean('is_default')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('rooms', function (Blueprint $table): void {
            $table->dropUnique('rooms_room_number_unique');
            $table->foreignId('hotel_id')->nullable()->after('id')->constrained('hotels')->nullOnDelete();
            $table->string('room_info', 120)->nullable()->after('room_name');
            $table->unique(['hotel_id', 'room_number'], 'rooms_hotel_room_number_unique');
        });

        Schema::table('guests', function (Blueprint $table): void {
            $table->string('phone', 30)->nullable()->change();
            $table->string('guest_type', 30)->default('local')->change();
            $table->boolean('is_group')->default(false)->after('guest_type');
            $table->string('group_description')->nullable()->after('is_group');
        });

        if (DB::table('rooms')->exists() || DB::table('bookings')->exists()) {
            $defaultHotelName = DB::table('settings')->where('key', 'guest_house_name')->value('value') ?: 'Main Hotel Property';
            $defaultAddress = DB::table('settings')->where('key', 'guest_house_address')->value('value');
            $defaultPhone = DB::table('settings')->where('key', 'guest_house_phone')->value('value');
            $defaultEmail = DB::table('settings')->where('key', 'guest_house_email')->value('value');

            $hotelId = DB::table('hotels')->insertGetId([
                'hotel_code' => 'HTL-1001',
                'name' => $defaultHotelName,
                'address' => $defaultAddress,
                'phone' => $defaultPhone,
                'email' => $defaultEmail,
                'description' => 'Default hotel property migrated from existing records.',
                'status' => 'active',
                'is_default' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('rooms')->whereNull('hotel_id')->update(['hotel_id' => $hotelId]);
        }
    }

    public function down(): void
    {
        Schema::table('guests', function (Blueprint $table): void {
            $table->dropColumn(['is_group', 'group_description']);
        });

        Schema::table('rooms', function (Blueprint $table): void {
            $table->dropUnique('rooms_hotel_room_number_unique');
            $table->dropConstrainedForeignId('hotel_id');
            $table->dropColumn('room_info');
            $table->unique('room_number', 'rooms_room_number_unique');
        });

        Schema::dropIfExists('hotels');
    }
};
