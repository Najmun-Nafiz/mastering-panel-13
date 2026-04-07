<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\PackageCategory;
use App\Models\Package;
use App\Models\AdminPackage;
use App\Models\AdminPackageHistory;
use App\Models\Account;
use App\Models\AccountTransfer;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Carbon\Carbon;

class PackageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $packageCategory = PackageCategory::create(['user_id' => 1, 'category_name' => 'Basic', 'status' => 1]);
        $package = Package::create(['user_id' => 1, 'package_category_id' => $packageCategory->id, 'package_name' => 'Starter'
        , 'package_price' => 0, 'package_validity' => 7, 'sms_qty' => 10, 'student_qty' => 5, 'status' => 1]);

        $user = User::where('email', 'admin@gmail.com')->first();
        $now = Carbon::now();
        $newPackage = AdminPackage::create([
            'user_id'           => 1,
            'package_by'        => $user->id,
            'package_id'        => $package->id,
            'start_date'        => $now,
            'end_date'          => $now->copy()->addDays($package->package_validity),
            'sms_remaining'     => $package->sms_qty,
            'student_remaining' => $package->student_qty,
            'status'            => 'active',
        ]);

        AdminPackageHistory::create([
            'user_id'       => 1,
            'package_by'    => $newPackage->package_by,
            'package_id'    => $newPackage->package_id,
            'start_date'    => $newPackage->start_date,
            'end_date'      => $newPackage->end_date,
            'sms_qty'       => $newPackage->sms_remaining,
            'student_qty'   => $newPackage->student_remaining,
            'assigned_by'   => 1,
        ]);

        $account = Account::firstOrCreate(
            ['id' => 1],
            [
                'account_name' => 'Main Account',
                'account_holder_name' => 'Admin',
                'account_number' => '01774444000',
                'account_balance' => 0,
                'status' => 1,
                'user_id' => 1,
            ]
        );

        $account->increment('account_balance', $package->package_price);
        AccountTransfer::create([
            'account_id'          => $account->id,
            'transfer_by'         => 1,
            'transfer_type'       => 'Credit',
            'transfer_amount'     => $package->package_price,
            'current_amount'      => $account->account_balance,
            'transfer_date'       => $now,
            'transfer_purpuse'    => 'Package purchase: ' . $package->package_name,
            'status'              => true,
        ]);
    }
}
