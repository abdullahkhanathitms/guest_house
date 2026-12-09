<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->decimal('base_price', 12, 2)->default(0);
            $table->unsignedTinyInteger('default_capacity')->default(2);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('room_number', 30)->unique();
            $table->string('room_name');
            $table->foreignId('room_type_id')->constrained('room_types')->restrictOnDelete();
            $table->string('floor', 30)->default('Ground');
            $table->unsignedTinyInteger('capacity')->default(2);
            $table->unsignedTinyInteger('num_beds')->default(1);
            $table->boolean('extra_bed_available')->default(true);
            $table->decimal('extra_bed_price', 12, 2)->default(1500);
            $table->decimal('regular_price', 12, 2);
            $table->decimal('seasonal_price', 12, 2)->nullable();
            $table->boolean('is_seasonal_active')->default(false);
            $table->text('description')->nullable();
            $table->json('facilities')->nullable();
            $table->enum('status', [
                'available',
                'occupied',
                'reserved',
                'cleaning',
                'maintenance',
                'out_of_order',
            ])->default('available')->index();
            $table->enum('cleaning_status', [
                'clean',
                'dirty',
                'cleaning_in_progress',
            ])->default('clean')->index();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('room_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->string('image_path');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('room_pricing', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('room_type_id')->nullable()->constrained('room_types')->cascadeOnDelete();
            $table->string('season_name');
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('price', 12, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('room_maintenance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('cost', 12, 2)->default(0);
            $table->date('reported_date');
            $table->date('resolved_date')->nullable();
            $table->enum('status', ['pending', 'in_progress', 'completed'])->default('pending')->index();
            $table->string('technician_name')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_maintenance');
        Schema::dropIfExists('room_pricing');
        Schema::dropIfExists('room_images');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('room_types');
    }
};
