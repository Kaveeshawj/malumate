
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();

            $table->foreignId('owner_id')
                ->constrained('owners');

            // Phase 2 adds the foreign key to workers.
            $table->unsignedBigInteger('worker_id')->nullable();

            $table->string('name', 150);

            $table->enum('role', [
                'owner',
                'manager',
                'worker'
            ]);

            $table->string('phone', 20);
            $table->string('password');

            $table->rememberToken();

            $table->enum('locale', ['si', 'en'])
                ->default('si');

            $table->boolean('is_active')->default(true);

            $table->timestamp('last_login_at')->nullable();

            $table->timestamps();

            $table->unique('phone', 'uq_users_phone');
            $table->unique('worker_id', 'uq_users_worker');

            $table->index(
                ['owner_id', 'role'],
                'idx_users_owner'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};

