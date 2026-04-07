<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $role = Role::create(['name' => 'superadmin', 'display_name' => 'superadmin', 'role_type' => 'primary']);
        $role = Role::create(['name' => 'admin_admin1', 'display_name' => 'admin', 'admin_id' => 1, 'role_type' => 'primary']); 
        
        // $role = Role::create(['name' => 'superadmin','guard_name'=>'api']);
        // $role = Role::create(['name' => 'admin','guard_name'=>'api']);   
        // $role = Role::create(['name' => 'manager','guard_name'=>'api']);   
        // $role = Role::create(['name' => 'staff','guard_name'=>'api']);   
        // $role = Role::create(['name' => 'user','guard_name'=>'api']);
    }
}
