<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per click, so popularity can be reported for any period and page.
     */
    public function up(): void
    {
        Schema::create('link_clicks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('link_id')->constrained()->cascadeOnDelete();
            $table->string('audience', 32)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('clicked_at')->useCurrent();

            $table->index(['link_id', 'clicked_at']);
            $table->index(['clicked_at', 'audience']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('link_clicks');
    }
};
