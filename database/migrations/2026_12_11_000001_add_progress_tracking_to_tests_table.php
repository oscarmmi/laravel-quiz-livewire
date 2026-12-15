<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tests', function (Blueprint $table) {
            $table->string('status', 32)->default('in_progress')->after('quiz_id')->index();
            $table->unsignedInteger('current_step')->default(0)->after('status');
            $table->timestamp('completed_at')->nullable()->after('time_spent');
        });

        // Mark legacy tests that already have submitted answers as completed
        $completedTestIds = DB::table('answers')
            ->whereNull('deleted_at')
            ->distinct()
            ->pluck('test_id');

        if ($completedTestIds->isNotEmpty()) {
            DB::table('tests')
                ->whereIn('id', $completedTestIds)
                ->update([
                    'status' => 'completed',
                    'completed_at' => DB::raw('updated_at'),
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('tests', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'current_step', 'completed_at']);
        });
    }
};
