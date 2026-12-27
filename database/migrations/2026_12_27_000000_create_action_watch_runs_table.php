<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('action_watch_runs', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('duration');
            $table->unsignedInteger('queries');
            $table->unsignedBigInteger('memory');
            $table->boolean('is_over_limit')->default(false);
            $table->boolean('is_failed')->default(false);
            $table->string('user_id')->nullable();
            $table->timestamp('created_at')->index();

            $table->index(['name', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('action_watch_runs');
    }
};
