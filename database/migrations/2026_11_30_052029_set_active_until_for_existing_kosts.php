<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $targetDate = '2027-06-01 23:59:59';

        DB::table('kosts')
            ->whereNull('active_until')
            ->update([
                'active_until' => $targetDate,
            ]);

        // Jika ada kost lama yang sudah terlanjur berstatus 'expired' dan ingin diaktifkan kembali:
        DB::table('kosts')
            ->where('status', 'expired')
            ->update([
                'status' => 'approved',
                'active_until' => $targetDate,
            ]);
    }

    public function down(): void
    {
        DB::table('kosts')
            ->where('active_until', '2027-06-01 23:59:59')
            ->update([
                'active_until' => null,
            ]);
    }
};