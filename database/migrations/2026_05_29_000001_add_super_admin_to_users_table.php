<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The seeded super-admin credentials. The super admin is a hidden,
     * platform-level account that is the ONLY user allowed to change the
     * application branding (name, title, colour, logo). It logs in by
     * username rather than email and is excluded from the "is the app set
     * up yet?" user counts so it never interferes with the setup wizard.
     */
    private const SUPER_ADMIN_USERNAME = 'haitomnsGroups';
    private const SUPER_ADMIN_EMAIL = 'haitomnsgroups@autocare.system';
    private const SUPER_ADMIN_PASSWORD = 'autoHat@4543';

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'username')) {
                $table->string('username')->nullable()->unique()->after('email');
            }
            if (!Schema::hasColumn('users', 'is_super_admin')) {
                $table->boolean('is_super_admin')->default(false)->after('is_active');
            }
        });

        // Seed (or refresh) the pre-existing super-admin account.
        DB::table('users')->updateOrInsert(
            ['username' => self::SUPER_ADMIN_USERNAME],
            [
                'name' => 'Super Admin',
                'email' => self::SUPER_ADMIN_EMAIL,
                'password' => Hash::make(self::SUPER_ADMIN_PASSWORD),
                'is_super_admin' => true,
                'is_active' => true,
                'company_id' => null,
                'role_id' => null,
                'created_by' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('users')->where('username', self::SUPER_ADMIN_USERNAME)->delete();

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'is_super_admin')) {
                $table->dropColumn('is_super_admin');
            }
            if (Schema::hasColumn('users', 'username')) {
                $table->dropUnique(['username']);
                $table->dropColumn('username');
            }
        });
    }
};
