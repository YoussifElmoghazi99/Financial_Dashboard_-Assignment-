<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //make permissions
        Permission::create(['name'=>'view records']);
        Permission::create(['name'=>'create records']);
        Permission::create(['name'=>'edit records']);
        Permission::create(['name'=>'delete records']);
        Permission::create(['name'=>'manage users']);

        //make roles
        $viewer = Role::create(['name' => 'viewer']);
        $analyst = Role::create(['name' => 'analyst']);
        $admin = Role::create(['name' => 'admin']);

        //give permissions for each role
        $viewer ->givePermissionTo(['view records']);
        
        $analyst ->givePermissionTo(['view records','create records','edit records']);

        $admin->givePermissionTo(Permission::all());

        // try fake users
        $adminUser = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true
        ]);
        $adminUser->assignRole('admin');
        
        $analystUser = User::create([
            'name' => 'Analyst User',
            'email' => 'analyst@example.com',
            'password' => bcrypt('password'),
            'role' => 'analyst',
            'is_active' => true
        ]);
        $analystUser->assignRole('analyst');
        
        $viewerUser = User::create([
            'name' => 'Viewer User',
            'email' => 'viewer@example.com',
            'password' => bcrypt('password'),
            'role' => 'viewer',
            'is_active' => true
        ]);
        $viewerUser->assignRole('viewer');
    }
}
