<?php

namespace Tests\Feature;

use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\WorkerLoginService;
use App\Modules\Crew\Models\Worker;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class WorkerPinLoginTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'hashing.default' => 'bcrypt',
            'hashing.bcrypt.rounds' => 12,
            'hashing.bcrypt.verify' => false,
        ]);
        Hash::forgetDrivers();
        Cache::flush();

        Schema::dropIfExists('users');
        Schema::dropIfExists('workers');
        Schema::dropIfExists('owners');

        Schema::create('owners', function (Blueprint $table) {
            $table->id();
            $table->string('business_name', 150);
            $table->string('contact_name', 150)->nullable();
            $table->string('phone', 20)->nullable();
            $table->enum('default_locale', ['si', 'en'])->default('si');
            $table->timestamps();
        });

        Schema::create('workers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('owner_id');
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
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('owner_id');
            $table->unsignedBigInteger('worker_id')->nullable();
            $table->string('name', 150);
            $table->enum('role', ['owner', 'manager', 'worker']);
            $table->string('phone', 20)->unique();
            $table->string('password');
            $table->string('remember_token', 100)->nullable();
            $table->enum('locale', ['si', 'en'])->default('si');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });
    }

    #[Test]
    public function creating_a_worker_creates_a_hashed_pin_login(): void
    {
        $ownerId = $this->createOwner();
        $worker = Worker::query()->create([
            'owner_id' => $ownerId,
            'full_name' => 'Test Worker',
            'nic_no' => '853202345V',
            'phone' => '+94 77 000 0001',
            'default_role' => 'CREW',
            'is_active' => true,
        ]);

        $user = (new WorkerLoginService)->createWorkerLogin($worker);

        $this->assertSame('0770000001', $user->phone);
        $this->assertSame('worker', $user->role);
        $this->assertNotSame('2345', $user->password);
        $this->assertTrue(Hash::check('2345', $user->password));
    }

    #[Test]
    public function correct_pin_logs_in_wrong_pin_and_inactive_fail_and_five_wrong_tries_lock(): void
    {
        $ownerId = $this->createOwner();
        $worker = Worker::query()->create([
            'owner_id' => $ownerId,
            'full_name' => 'Test Worker',
            'nic_no' => '853202345V',
            'phone' => '0770000002',
            'default_role' => 'CREW',
            'is_active' => true,
        ]);
        (new WorkerLoginService)->createWorkerLogin($worker);

        $this->post('/login', ['phone' => '94770000002', 'password' => '2345'])->assertRedirect('/worker/dashboard');

        auth()->logout();
        $this->post('/login', ['phone' => '0770000002', 'password' => '9999'])->assertSessionHasErrors('password');

        for ($i = 0; $i < 4; $i++) {
            $this->post('/login', ['phone' => '0770000002', 'password' => '9999']);
        }

        $this->post('/login', ['phone' => '0770000002', 'password' => '2345'])->assertSessionHasErrors('password');

        $workerLogin = User::query()->where('worker_id', $worker->id)->first();
        $workerLogin->update(['is_active' => false]);
        $this->post('/login', ['phone' => '0770000002', 'password' => '2345'])->assertSessionHasErrors('password');
    }

    #[Test]
    public function existing_two_a_bcrypt_owner_hash_authenticates_and_incorrect_password_fails(): void
    {
        $ownerId = $this->createOwner();
        $twoAHash = password_hash('OwnerSecret', PASSWORD_BCRYPT, ['cost' => 12]);
        $twoAHash = '$2a$'.substr($twoAHash, 4);

        DB::table('users')->insert([
            'owner_id' => $ownerId,
            'worker_id' => null,
            'name' => 'Existing Owner',
            'role' => 'owner',
            'phone' => '0770000090',
            'password' => $twoAHash,
            'locale' => 'en',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertTrue(Hash::check('OwnerSecret', $twoAHash));
        $this->post('/login', ['phone' => '0770000090', 'password' => 'OwnerSecret'])->assertRedirect('/owner/dashboard');

        auth()->logout();
        Cache::flush();
        $this->post('/login', ['phone' => '0770000090', 'password' => 'WrongSecret'])->assertSessionHasErrors('password');
    }

    #[Test]
    public function successful_login_rehashes_lower_cost_bcrypt_hash(): void
    {
        $ownerId = $this->createOwner();
        $lowCostHash = password_hash('OwnerSecret', PASSWORD_BCRYPT, ['cost' => 10]);

        DB::table('users')->insert([
            'owner_id' => $ownerId,
            'worker_id' => null,
            'name' => 'Existing Owner',
            'role' => 'owner',
            'phone' => '0770000091',
            'password' => $lowCostHash,
            'locale' => 'en',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertTrue(Hash::needsRehash($lowCostHash));
        $this->post('/login', ['phone' => '0770000091', 'password' => 'OwnerSecret'])->assertRedirect('/owner/dashboard');

        $rehashes = User::query()->where('phone', '0770000091')->firstOrFail();
        $this->assertStringStartsWith('$2y$12$', $rehashes->password);
        $this->assertFalse(Hash::needsRehash($rehashes->password));
        $this->assertTrue(Hash::check('OwnerSecret', $rehashes->password));
    }

    #[Test]
    public function changing_nic_rotates_pin(): void
    {
        $ownerId = $this->createOwner();
        $worker = Worker::query()->create([
            'owner_id' => $ownerId,
            'full_name' => 'Test Worker',
            'nic_no' => '853202345V',
            'phone' => '0770000003',
            'default_role' => 'CREW',
            'is_active' => true,
        ]);
        $service = new WorkerLoginService;
        $service->createWorkerLogin($worker);

        $this->post('/login', ['phone' => '0770000003', 'password' => '2345'])->assertRedirect('/worker/dashboard');
        auth()->logout();

        $worker->update(['nic_no' => '199085308999']);
        $service->updateWorkerLoginPin($worker, true);

        $this->post('/login', ['phone' => '0770000003', 'password' => '2345'])->assertSessionHasErrors('password');
        $this->post('/login', ['phone' => '0770000003', 'password' => '8999'])->assertRedirect('/worker/dashboard');
    }

    #[Test]
    public function owner_password_and_worker_route_isolation_work(): void
    {
        $ownerId = $this->createOwner();
        $owner = User::query()->create([
            'owner_id' => $ownerId,
            'worker_id' => null,
            'name' => 'Owner',
            'role' => 'owner',
            'phone' => '0770000004',
            'password' => Hash::make('StrongOwnerPassword'),
            'locale' => 'si',
            'is_active' => true,
        ]);

        $this->post('/login', ['phone' => '0770000004', 'password' => 'StrongOwnerPassword'])->assertRedirect('/owner/dashboard');

        auth()->logout();

        $worker = Worker::query()->create([
            'owner_id' => $ownerId,
            'full_name' => 'Test Worker',
            'nic_no' => '853202345V',
            'phone' => '0770000005',
            'default_role' => 'CREW',
            'is_active' => true,
        ]);
        (new WorkerLoginService)->createWorkerLogin($worker);

        $this->post('/login', ['phone' => '0770000005', 'password' => '2345'])->assertRedirect('/worker/dashboard');
        $this->get('/owner/dashboard')->assertForbidden();

        $this->assertNotSame($owner->phone, '0770000005');
    }

    private function createOwner(): int
    {
        return DB::table('owners')->insertGetId([
            'business_name' => 'Test Owner',
            'contact_name' => 'Owner',
            'phone' => '0770000004',
            'default_locale' => 'si',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
