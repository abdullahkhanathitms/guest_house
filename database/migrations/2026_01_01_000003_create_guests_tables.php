<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guests', function (Blueprint $table) {
            $table->id();
            $table->string('guest_code', 30)->unique();
            $table->string('full_name')->index();
            $table->string('father_husband_name')->nullable();
            $table->string('cnic', 30)->nullable()->index();
            $table->string('phone', 30)->index();
            $table->string('alternate_phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('country', 100)->default('Pakistan');
            $table->string('nationality', 100)->default('Pakistani');
            $table->string('passport_number', 50)->nullable()->index();
            $table->string('visa_number', 80)->nullable();
            $table->date('visa_expiry')->nullable();
            $table->enum('guest_type', ['local', 'foreign', 'corporate', 'vip'])->default('local')->index();
            $table->string('photo_path')->nullable();
            $table->string('cnic_front_path')->nullable();
            $table->string('cnic_back_path')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('guest_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guest_id')->constrained()->cascadeOnDelete();
            $table->enum('document_type', ['cnic_front', 'cnic_back', 'passport', 'visa', 'photo', 'other'])->default('other');
            $table->string('file_path');
            $table->string('original_name')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_documents');
        Schema::dropIfExists('guests');
    }
};
