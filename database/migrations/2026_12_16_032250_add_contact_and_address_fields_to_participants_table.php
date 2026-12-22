<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('participants', function (Blueprint $table) {
            $table->string('mobile_number', 30)->nullable()->after('email');
            $table->string('region', 120)->nullable()->after('address');
            $table->string('province', 120)->nullable()->after('region');
            $table->string('city', 120)->nullable()->after('province');
            $table->string('barangay', 120)->nullable()->after('city');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('participants', function (Blueprint $table) {
            $table->dropColumn([
                'mobile_number',
                'region',
                'province',
                'city',
                'barangay',
            ]);
        });
    }
};
