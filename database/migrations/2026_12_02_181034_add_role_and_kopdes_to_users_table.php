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
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('admin_kopdes_daerah'); // developer, admin_pusat, admin_kopdes_daerah
            $table->foreignId('kopdes_id')->nullable()->constrained('kopdes')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['kopdes_id']);
            $table->dropColumn(['role', 'kopdes_id']);
        });
    }
};
