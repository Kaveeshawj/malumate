<?php

namespace Tests\Feature;

use App\Modules\Auth\Models\User;
use App\Modules\Boats\Models\Boat;
use App\Modules\Crew\Models\Owner;
use App\Modules\Crew\Models\Worker;
use App\Modules\Settlements\Models\TripSettlement;
use App\Modules\Trips\Models\Trip;
use App\Modules\Trips\Models\TripCrew;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OwnerDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['trip_settlements', 'trip_crew', 'trips', 'workers', 'boats', 'users', 'owners'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('owners', function (Blueprint $table) {
            $table->id();
            $table->string('business_name', 150);
            $table->string('contact_name', 150)->nullable();
            $table->string('phone', 20)->nullable();
            $table->enum('default_locale', ['si', 'en'])->default('si');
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

        Schema::create('boats', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('owner_id');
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
        });

        Schema::create('workers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('owner_id');
            $table->string('full_name', 150);
            $table->string('phone', 20)->nullable();
            $table->enum('default_role', ['CAPTAIN', 'CREW'])->default('CREW');
            $table->boolean('is_active')->default(true);
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('owner_id');
            $table->unsignedBigInteger('boat_id');
            $table->string('trip_no', 30);
            $table->dateTime('departed_at')->nullable();
            $table->dateTime('expected_return_at')->nullable();
            $table->dateTime('landed_at')->nullable();
            $table->enum('status', ['PLANNED', 'AT_SEA', 'LANDED', 'REVIEW', 'SETTLED', 'CANCELLED'])->default('PLANNED');
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('trip_crew', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('trip_id');
            $table->unsignedBigInteger('worker_id');
            $table->enum('crew_role', ['CAPTAIN', 'CREW'])->default('CREW');
            $table->decimal('share_weight', 5, 2)->default(1);
            $table->decimal('supin_amount', 14, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('trip_settlements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('owner_id');
            $table->unsignedBigInteger('boat_id');
            $table->unsignedBigInteger('trip_id');
            $table->enum('status', ['FINAL', 'VOID'])->default('FINAL');
            $table->decimal('gross_income', 14, 2)->default(0);
            $table->decimal('total_expenses', 14, 2)->default(0);
            $table->decimal('trip_result', 14, 2)->default(0);
            $table->decimal('loss_recovered', 14, 2)->default(0);
            $table->decimal('distributable_profit', 14, 2)->default(0);
            $table->decimal('trip_loss', 14, 2)->default(0);
            $table->unsignedSmallInteger('owner_share_bp')->default(3750);
            $table->decimal('owner_share', 14, 2)->default(0);
            $table->decimal('crew_pool', 14, 2)->default(0);
            $table->decimal('supin_total', 14, 2)->default(0);
            $table->decimal('loss_allowance_total', 14, 2)->default(0);
            $table->decimal('owner_net_share', 14, 2)->default(0);
            $table->unsignedSmallInteger('crew_count')->default(0);
            $table->char('inputs_hash', 64)->default(str_repeat('0', 64));
            $table->unsignedBigInteger('finalized_by');
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();
        });
    }

    #[Test]
    public function owner_dashboard_uses_owner_scoped_database_counts_and_trips(): void
    {
        $owner = Owner::query()->create(['business_name' => 'Test Fleet', 'contact_name' => 'Owner', 'phone' => '0770000001', 'default_locale' => 'en']);
        $otherOwner = Owner::query()->create(['business_name' => 'Other Fleet', 'contact_name' => 'Other', 'phone' => '0770000009', 'default_locale' => 'en']);

        $user = User::query()->create([
            'owner_id' => $owner->id,
            'worker_id' => null,
            'name' => 'Owner Name',
            'role' => 'owner',
            'phone' => '0770000001',
            'password' => Hash::make('StrongOwnerPassword'),
            'locale' => 'en',
            'is_active' => true,
        ]);

        $boat = Boat::query()->create(['owner_id' => $owner->id, 'name' => 'Boat One', 'is_active' => true]);
        $deletedBoat = Boat::query()->create(['owner_id' => $owner->id, 'name' => 'Deleted Boat', 'is_active' => false]);
        $deletedBoat->delete();

        $otherBoat = Boat::query()->create(['owner_id' => $otherOwner->id, 'name' => 'Other Boat', 'is_active' => true]);

        $tripOne = Trip::query()->create(['owner_id' => $owner->id, 'boat_id' => $boat->id, 'trip_no' => 'T-2026-0001', 'status' => 'AT_SEA', 'departed_at' => now()->subDay(), 'expected_return_at' => now()->addDay()]);
        $tripTwo = Trip::query()->create(['owner_id' => $owner->id, 'boat_id' => $boat->id, 'trip_no' => 'T-2026-0002', 'status' => 'AT_SEA', 'departed_at' => now()->subHours(8), 'expected_return_at' => now()->addDay()]);
        $pendingTrip = Trip::query()->create(['owner_id' => $owner->id, 'boat_id' => $boat->id, 'trip_no' => 'T-2026-0003', 'status' => 'LANDED', 'departed_at' => now()->subDays(3), 'landed_at' => now()->subDay()]);
        $settledTrip = Trip::query()->create(['owner_id' => $owner->id, 'boat_id' => $boat->id, 'trip_no' => 'T-2026-0004', 'status' => 'SETTLED', 'departed_at' => now()->subDays(5), 'landed_at' => now()->subDays(4), 'settled_at' => now()->subDays(3)]);
        Trip::query()->create(['owner_id' => $otherOwner->id, 'boat_id' => $otherBoat->id, 'trip_no' => 'T-OTHER-0001', 'status' => 'AT_SEA', 'departed_at' => now()->subDay()]);

        $worker = Worker::query()->create(['owner_id' => $owner->id, 'full_name' => 'Captain One', 'phone' => '0770000011', 'default_role' => 'CAPTAIN', 'is_active' => true]);
        TripCrew::query()->create(['trip_id' => $tripOne->id, 'worker_id' => $worker->id, 'crew_role' => 'CAPTAIN', 'share_weight' => '1.00', 'supin_amount' => '0.00']);
        TripCrew::query()->create(['trip_id' => $tripTwo->id, 'worker_id' => $worker->id, 'crew_role' => 'CREW', 'share_weight' => '1.00', 'supin_amount' => '0.00']);

        TripSettlement::query()->create([
            'owner_id' => $owner->id,
            'boat_id' => $boat->id,
            'trip_id' => $settledTrip->id,
            'status' => 'FINAL',
            'gross_income' => '1000.00',
            'total_expenses' => '400.00',
            'trip_result' => '600.00',
            'owner_net_share' => '225.00',
            'crew_count' => 1,
            'finalized_by' => $user->id,
            'finalized_at' => now(),
        ]);

        $this->assertTrue($user->isOwner());
        $response = $this->actingAs($user)->get('/owner/dashboard');

        $response->assertOk();
        $response->assertViewHas('owner', fn (Owner $viewOwner) => $viewOwner->id === $owner->id);
        $response->assertViewHas('summary', function (array $summary) {
            return $summary['total_boats'] === 1
                && $summary['boats_at_sea'] === 1
                && $summary['ongoing_trips'] === 2
                && $summary['pending_settlements'] === 1;
        });
        $response->assertViewHas('ongoingTrips', fn ($trips) => $trips->count() === 2 && $trips->every(fn ($trip) => $trip->owner_id === 1));
        $response->assertViewHas('recentTrips', fn ($trips) => $trips->count() === 4 && $trips->every(fn ($trip) => $trip->owner_id === 1));
        $response->assertDontSeeText('T-OTHER-0001');
    }

    #[Test]
    public function owner_dashboard_shows_empty_statistics_when_owner_has_no_records(): void
    {
        $owner = Owner::query()->create(['business_name' => 'Empty Fleet', 'contact_name' => 'Owner', 'default_locale' => 'en']);
        $user = User::query()->create([
            'owner_id' => $owner->id,
            'worker_id' => null,
            'name' => 'Empty Owner',
            'role' => 'owner',
            'phone' => '0770000021',
            'password' => Hash::make('StrongOwnerPassword'),
            'locale' => 'en',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get('/owner/dashboard');

        $response->assertOk();
        $response->assertViewHas('summary', fn (array $summary) => $summary['total_boats'] === 0
            && $summary['boats_at_sea'] === 0
            && $summary['ongoing_trips'] === 0
            && $summary['pending_settlements'] === 0);
        $response->assertSeeText('No trip history');
    }
}
