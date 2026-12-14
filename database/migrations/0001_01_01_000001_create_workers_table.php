<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('owners');
            $table->string('full_name', 150);
            $table->string('nickname', 80)->nullable();
            $table->string('nic_no', 20)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('emergency_contact_name', 150)->nullable();
            $table->string('emergency_contact_phone', 20)->nullable();
            $table->enum('default_role', ['CAPTAIN', 'CREW'])->default('CREW');
            $table->date('joined_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
            $table->unique(['owner_id', 'nic_no'], 'uq_workers_owner_nic');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workers');
    }
};
