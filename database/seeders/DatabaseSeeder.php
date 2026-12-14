<?php

namespace Database\Seeders;

use App\Modules\Auth\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $ownerId = DB::table('owners')->insertGetId([
            'business_name' => 'කවීෂා',
            'contact_name' => 'අජිත්',
            'phone' => '0770000000',
            'default_locale' => 'si',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $ownerWorkerId = DB::table('workers')->insertGetId([
            'owner_id' => $ownerId,
            'full_name' => 'ඩෙමෝ හිමිකරු',
            'phone' => '0770000000',
            'default_role' => 'CREW',
            'joined_on' => now()->toDateString(),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ([
            [1, 'කෙලවල්ලා', 'Yellowfin tuna'], [2, 'බලයා', 'Skipjack tuna'], [3, 'තෝරා', 'Seer fish'],
            [4, 'පරවා', 'Trevally (Paraw)'], [5, 'තලපත්', 'Sailfish'], [6, 'මෝරා', 'Shark'],
            [7, 'සාලයා', 'Sardine'], [8, 'හල්මැස්සා', 'Anchovy'], [9, 'ඉස්සා', 'Prawn'],
            [10, 'කකුළුවා', 'Crab'], [11, 'දැල්ලා', 'Squid'], [12, 'ලොබ්ස්ටර්', 'Lobster'],
            [13, 'මිශ්‍ර කුඩා මාළු', 'Mixed small fish'], [14, 'වෙනත් මාළු', 'Other fish'],
        ] as [$id, $nameSi, $nameEn]) {
            DB::table('fish_types')->insert([
                'id' => $id,
                'owner_id' => null,
                'name_si' => $nameSi,
                'name_en' => $nameEn,
                'sort_order' => $id,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ([
            ['ICE', 'අයිස්', 'Ice'], ['DIESEL', 'ඩීසල්', 'Diesel'], ['FOOD', 'සිල්ලර බඩු ', 'Food'],
            ['VEGETABLES', 'එළවළු', 'Vegetables'], ['WATER', 'වතුර', 'Water'], ['REPAIRS', 'අලුත්වැඩියා', 'Repairs'],
            ['MEDICINE', 'බෙහෙත් ', 'Medicine'], ['OTHER', 'වෙනත්', 'Other'],
        ] as $index => [$code, $nameSi, $nameEn]) {
            DB::table('expense_categories')->insert([
                'owner_id' => null,
                'code' => $code,
                'name_si' => $nameSi,
                'name_en' => $nameEn,
                'sort_order' => $index + 1,
                'is_system' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $ownerUser = User::query()->create([
            'owner_id' => $ownerId,
            'worker_id' => $ownerWorkerId,
            'name' => 'ඩෙමෝ හිමිකරු',
            'role' => 'owner',
            'phone' => '0770000000',
            'password' => Hash::make('1234'),
            'locale' => 'si',
            'is_active' => true,
        ]);

        foreach ([
            [2, '2026-11-28', '200.00'],
            [1, '2026-12-06', '850.00'],
            [2, '2026-12-06', '200.00'],
            [3, '2026-12-06', '1500.00'],
            [7, '2026-12-06', '100.00'],
        ] as [$fishTypeId, $priceDate, $price]) {
            DB::table('fish_prices')->insert([
                'owner_id' => $ownerId,
                'fish_type_id' => $fishTypeId,
                'price_date' => $priceDate,
                'price_per_kg' => $price,
                'created_by' => $ownerUser->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
