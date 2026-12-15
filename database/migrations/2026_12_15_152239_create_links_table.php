<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('links', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            // A link goes either to a web address or to one of our sub-pages.
            $table->string('url', 2048)->nullable();
            $table->foreignId('opens_sub_page_id')->nullable()->constrained('sub_pages')->nullOnDelete();
            // A path on the public disk, or a full URL (links imported from WordPress).
            $table->string('icon')->nullable();
            $table->string('background_colour', 7)->default('#021E42');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('links');
    }
};
