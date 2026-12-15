<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Where a link appears (its tags): on one of the four main pages (audience), or on a
     * sub-page. Each placement has its own position, so a link can sit in a different
     * place on each page it appears on.
     */
    public function up(): void
    {
        Schema::create('placements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('link_id')->constrained()->cascadeOnDelete();
            $table->string('audience', 32)->nullable();
            $table->foreignId('sub_page_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['link_id', 'audience']);
            $table->unique(['link_id', 'sub_page_id']);
            $table->index(['audience', 'position']);
            $table->index(['sub_page_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('placements');
    }
};
