<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('worker_advances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('owners');
            $table->foreignId('worker_id')->constrained('workers');
            $table->foreignId('trip_id')->nullable()->constrained('trips');
            $table->decimal('amount', 14, 2);
            $table->date('given_on');
            $table->string('note', 255)->nullable();
            $table->enum('status', ['OPEN', 'PARTIAL', 'RECOVERED', 'WRITTEN_OFF'])->default('OPEN');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        Schema::create('trip_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('owners');
            $table->foreignId('boat_id')->constrained('boats');
            $table->foreignId('trip_id')->constrained('trips');
            $table->enum('status', ['FINAL', 'VOID'])->default('FINAL');
            $table->tinyInteger('active_key')->nullable()->storedAs("CASE WHEN status = 'FINAL' THEN 1 ELSE NULL END");
            $table->decimal('gross_income', 14, 2);
            $table->decimal('total_expenses', 14, 2);
            $table->decimal('trip_result', 14, 2);
            $table->decimal('loss_recovered', 14, 2)->default(0);
            $table->decimal('distributable_profit', 14, 2)->default(0);
            $table->decimal('trip_loss', 14, 2)->default(0);
            $table->unsignedSmallInteger('owner_share_bp');
            $table->decimal('owner_share', 14, 2)->default(0);
            $table->decimal('crew_pool', 14, 2)->default(0);
            $table->decimal('supin_total', 14, 2)->default(0);
            $table->decimal('loss_allowance_total', 14, 2)->default(0);
            $table->decimal('owner_net_share', 14, 2);
            $table->unsignedSmallInteger('crew_count');
            $table->char('inputs_hash', 64);
            $table->foreignId('finalized_by')->constrained('users');
            $table->timestamp('finalized_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users');
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason', 255)->nullable();
            $table->timestamps();
            $table->unique(['trip_id', 'active_key'], 'uq_settlement_one_active');
        });

        Schema::create('settlement_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('settlement_id')->constrained('trip_settlements');
            $table->foreignId('worker_id')->constrained('workers');
            $table->string('worker_name_snapshot', 150);
            $table->enum('crew_role', ['CAPTAIN', 'CREW'])->default('CREW');
            $table->decimal('share_weight', 5, 2)->default(1);
            $table->decimal('gross_share', 14, 2)->default(0);
            $table->decimal('supin_amount', 14, 2)->default(0);
            $table->decimal('loss_allowance', 14, 2)->default(0);
            $table->decimal('advance_deducted', 14, 2)->default(0);
            $table->decimal('net_payable', 14, 2)->storedAs('gross_share + supin_amount + loss_allowance - advance_deducted');
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamps();
            $table->unique(['settlement_id', 'worker_id'], 'uq_sl_settlement_worker');
        });

        Schema::create('advance_recoveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('advance_id')->constrained('worker_advances');
            $table->foreignId('settlement_line_id')->constrained('settlement_lines');
            $table->decimal('amount', 14, 2);
            $table->timestamp('created_at')->nullable();
            $table->unique(['advance_id', 'settlement_line_id'], 'uq_ar_pair');
        });

        Schema::create('boat_loss_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('owners');
            $table->foreignId('boat_id')->constrained('boats');
            $table->foreignId('trip_id')->constrained('trips');
            $table->foreignId('settlement_id')->nullable()->constrained('trip_settlements');
            $table->enum('entry_type', ['LOSS', 'RECOVERY', 'ADJUSTMENT', 'REVERSAL']);
            $table->decimal('amount', 14, 2);
            $table->string('note', 255)->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('boat_loss_ledger');
        Schema::dropIfExists('advance_recoveries');
        Schema::dropIfExists('settlement_lines');
        Schema::dropIfExists('trip_settlements');
        Schema::dropIfExists('worker_advances');
    }
};
