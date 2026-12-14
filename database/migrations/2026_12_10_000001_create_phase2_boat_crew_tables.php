<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('boats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('owners');
            $table->string('name', 100);
            $table->string('registration_no', 50)->nullable();
            $table->string('boat_type', 50)->nullable();
            $table->unsignedSmallInteger('owner_share_bp')->default(3750);
            $table->decimal('loss_allowance_pool', 14, 2)->default(0);
            $table->boolean('loss_allowance_in_carryforward')->default(false);
            $table->enum('supin_mode', ['MANUAL', 'FIXED', 'PERCENT_OF_DISTRIBUTABLE'])->default('MANUAL');
            $table->decimal('supin_fixed_amount', 14, 2)->default(0);
            $table->unsignedSmallInteger('supin_percent_bp')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
            $table->index(['owner_id', 'is_active'], 'idx_boats_owner');
        });

        Schema::create('files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('owners');
            $table->string('stored_path', 255)->unique('uq_files_path');
            $table->string('original_name', 255);
            $table->string('mime_type', 100);
            $table->unsignedInteger('size_bytes');
            $table->char('sha256', 64)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('worker_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_id')->constrained('workers')->cascadeOnDelete();
            $table->foreignId('file_id')->unique('uq_worker_documents_file')->constrained('files');
            $table->enum('doc_type', ['NIC_FRONT', 'NIC_BACK', 'PHOTO', 'OTHER']);
            $table->timestamp('created_at')->nullable();
            $table->index(['worker_id', 'doc_type'], 'idx_worker_documents_worker');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('worker_id')->references('id')->on('workers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['worker_id']);
        });
        Schema::dropIfExists('worker_documents');
        Schema::dropIfExists('files');
        Schema::dropIfExists('boats');
    }
};
