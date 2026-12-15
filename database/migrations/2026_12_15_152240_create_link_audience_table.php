<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A link's tags. Each tag has its own position, so a link can sit in a
     * different place on each page it appears on.
     */
    public function up(): void
    {
        Schema::create('link_audience', function (Blueprint $table) {
            $table->id();
            $table->foreignId('link_id')->constrained()->cascadeOnDelete();
            $table->string('audience', 32);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['link_id', 'audience']);
            $table->index(['audience', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('link_audience');
    }
};
