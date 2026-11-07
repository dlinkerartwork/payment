<?php

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionSeed extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $role = Role::firstOrCreate(['name'=>'Administrator','guard_name'=>'web']);
        $permission = Permission::firstOrCreate(['name' => "Master Data Permission Read"]);
        $role->givePermissionTo($permission);
        $permission = Permission::firstOrCreate(['name' => "Master Data Permission Update"]);
        $role->givePermissionTo($permission);
        $permission = Permission::firstOrCreate(['name' => "Master Data Permission Delete"]);
        $role->givePermissionTo($permission);
        $permission = Permission::firstOrCreate(['name' => "Master Data Permission Create"]);
        $role->givePermissionTo($permission);
        $permission = Permission::firstOrCreate(['name' => "Master Data Role Create"]);
        $role->givePermissionTo($permission);
        $permission = Permission::firstOrCreate(['name' => "Master Data Role Read"]);
        $role->givePermissionTo($permission);
        $permission = Permission::firstOrCreate(['name' => "Master Data Role Update"]);
        $role->givePermissionTo($permission);
        $permission = Permission::firstOrCreate(['name' => "Master Data Role Delete"]);
        $role->givePermissionTo($permission);

        $permission = Permission::firstOrCreate(['name' => "Master Data Layanan Create"]);
        $role->givePermissionTo($permission);
        $permission = Permission::firstOrCreate(['name' => "Master Data Layanan Read"]);
        $role->givePermissionTo($permission);
        $permission = Permission::firstOrCreate(['name' => "Master Data Layanan Update"]);
        $role->givePermissionTo($permission);
        $permission = Permission::firstOrCreate(['name' => "Master Data Layanan Delete"]);
        $role->givePermissionTo($permission);

        $permission = Permission::firstOrCreate(['name' => "Master Data User Create"]);
        $role->givePermissionTo($permission);
        $permission = Permission::firstOrCreate(['name' => "Master Data User Read"]);
        $role->givePermissionTo($permission);
        $permission = Permission::firstOrCreate(['name' => "Master Data User Update"]);
        $role->givePermissionTo($permission);
        $permission = Permission::firstOrCreate(['name' => "Master Data User Delete"]);
        $role->givePermissionTo($permission);
        $permission = Permission::firstOrCreate(['name' => "Master Data User Block"]);
        $role->givePermissionTo($permission);

        $permission = Permission::firstOrCreate(['name' => "Master Data Customer Create"]);
        $role->givePermissionTo($permission);
        $permission = Permission::firstOrCreate(['name' => "Master Data Customer Read"]);
        $role->givePermissionTo($permission);
        $permission = Permission::firstOrCreate(['name' => "Master Data Customer Update"]);
        $role->givePermissionTo($permission);
        $permission = Permission::firstOrCreate(['name' => "Master Data Customer Delete"]);
        $role->givePermissionTo($permission);
	$permission = Permission::firstOrCreate(['name' => "Master Data Customer Block"]);
        $role->givePermissionTo($permission);


        $permission = Permission::firstOrCreate(['name' => "Setting General Read"]);
        $role->givePermissionTo($permission);
        $permission = Permission::firstOrCreate(['name' => "Setting General Update"]);
        $role->givePermissionTo($permission);


        $permission = Permission::firstOrCreate(['name' => "Payment Input"]);
        $role->givePermissionTo($permission);

        $permission = Permission::firstOrCreate(['name' => "Payment History Read"]);
        $role->givePermissionTo($permission);
        $permission = Permission::firstOrCreate(['name' => "Payment History Delete"]);
        $role->givePermissionTo($permission);

        $permission = Permission::firstOrCreate(['name' => "Payment Rekapitulasi"]);
        $role->givePermissionTo($permission);

        $permission = Permission::firstOrCreate(['name' => "Status Pembayaran"]);
        $role->givePermissionTo($permission);

        $permission = Permission::firstOrCreate(['name' => "Chart Transaksi"]);
        $role->givePermissionTo($permission);

        $permission = Permission::firstOrCreate(['name' => "Payment History Update"]);
        $role->givePermissionTo($permission);
        $permission = Permission::firstOrCreate(['name' => "Cari Pelanggan"]);
        $role->givePermissionTo($permission);


		
    }
}
