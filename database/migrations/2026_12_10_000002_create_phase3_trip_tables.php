<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('owners');
            $table->foreignId('boat_id')->constrained('boats');
            $table->string('trip_no', 30);
            $table->dateTime('departed_at')->nullable();
            $table->dateTime('expected_return_at')->nullable();
            $table->dateTime('landed_at')->nullable();
            $table->date('price_date')->nullable();
            $table->enum('status', ['PLANNED', 'AT_SEA', 'LANDED', 'REVIEW', 'SETTLED', 'CANCELLED'])->default('PLANNED');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();
            $table->tinyInteger('at_sea_key')->nullable()->storedAs("CASE WHEN status = 'AT_SEA' THEN 1 ELSE NULL END");
            $table->unique(['owner_id', 'trip_no'], 'uq_trips_owner_no');
            $table->unique(['boat_id', 'at_sea_key'], 'uq_trips_one_at_sea');
            $table->index(['boat_id', 'status'], 'idx_trips_boat_status');
        });

        Schema::create('trip_crew', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained('trips')->cascadeOnDelete();
            $table->foreignId('worker_id')->constrained('workers');
            $table->enum('crew_role', ['CAPTAIN', 'CREW'])->default('CREW');
            $table->decimal('share_weight', 5, 2)->default(1);
            $table->decimal('supin_amount', 14, 2)->default(0);
            $table->tinyInteger('captain_slot')->nullable()->storedAs("CASE WHEN crew_role = 'CAPTAIN' THEN 1 ELSE NULL END");
            $table->timestamps();
            $table->unique(['trip_id', 'worker_id'], 'uq_trip_crew_worker');
            $table->unique(['trip_id', 'captain_slot'], 'uq_trip_crew_one_captain');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_crew');
        Schema::dropIfExists('trips');
    }
};
