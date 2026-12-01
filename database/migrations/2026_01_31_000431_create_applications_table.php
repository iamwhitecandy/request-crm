<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('type');
            $table->string('full_name');
            $table->string('client_code')->nullable();
            $table->string('phone');
            $table->string('subject');
            $table->string('photo_path')->nullable();
            $table->string('status')->default('На рассмотрении');

            $table->string('source_channel')->nullable();
            $table->string('department')->nullable();
            $table->string('external_ref')->nullable();
            $table->string('service_tier')->nullable();
            $table->string('region')->nullable();
            $table->string('budget_limit')->nullable();
            $table->string('processed_date')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('secondary_email')->nullable();
            $table->string('batch_code')->nullable();
            $table->string('account_number')->nullable();
            $table->string('external_url')->nullable();
            $table->string('stage')->nullable();

            $table->string('manager')->nullable();
            $table->string('stage_date')->nullable();
            $table->string('processed_time')->nullable();
            $table->string('company_name')->nullable();
            $table->text('additional_info')->nullable();
            $table->string('payment_status')->nullable();
            $table->string('price')->nullable();
            $table->string('currency')->nullable();
            $table->string('first_manager')->nullable();
            $table->string('first_time')->nullable();
            $table->timestamp('sheet_exported_at')->nullable();
            $table->foreignId('sheet_exported_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
