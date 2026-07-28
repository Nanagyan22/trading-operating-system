<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parsed_signals', function (Blueprint $table): void {
            $table->timestamp('scheduled_at')
                  ->nullable()
                  ->after('signal_issued_at')
                  ->comment('Future execution timestamp for scheduled manual trades.');
        });
    }

    public function down(): void
    {
        Schema::table('parsed_signals', function (Blueprint $table): void {
            $table->dropColumn('scheduled_at');
        });
    }
};
