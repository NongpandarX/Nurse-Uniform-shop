<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * เพิ่มคอลัมน์ price (ราคาขายหน้าร้าน) ในตาราง product_variants เริ่มต้น 0.00
     */
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->default(0.00)->after('option')
                ->comment('ราคาขายหน้าร้านต่อชิ้น (เริ่มต้น 0.00 สามารถปรับในระบบแอดมินได้)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropColumn('price');
        });
    }
};

