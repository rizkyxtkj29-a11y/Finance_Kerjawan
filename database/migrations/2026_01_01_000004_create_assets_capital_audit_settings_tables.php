<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->string('category', 80);
            $table->date('purchase_date');
            $table->decimal('acquisition_cost', 18, 2);
            $table->unsignedSmallInteger('useful_life_years')->default(5);
            $table->decimal('salvage_value', 18, 2)->default(0);
            $table->string('depreciation_method', 30)->default('straight_line'); // none, straight_line
            $table->string('location')->nullable();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->string('condition', 30)->default('baik'); // baik, rusak_ringan, rusak_berat
            $table->string('ownership_status', 30)->default('milik_bumk'); // milik_bumk, sewa, hibah
            $table->string('document_path')->nullable();
            $table->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
        });

        Schema::create('capital_records', function (Blueprint $table) {
            $table->id();
            $table->date('record_date');
            $table->string('type', 20); // initial, addition, withdrawal
            $table->string('source');
            $table->decimal('amount', 18, 2);
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->foreignId('account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
        });

        Schema::create('account_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->date('reconciled_date');
            $table->decimal('system_balance', 18, 2);
            $table->decimal('physical_balance', 18, 2);
            $table->decimal('difference', 18, 2);
            $table->text('notes')->nullable();
            $table->foreignId('reconciled_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60)->index();
            $table->string('auditable_type')->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('reason')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('group', 50)->default('general');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('account_reconciliations');
        Schema::dropIfExists('capital_records');
        Schema::dropIfExists('assets');
    }
};
