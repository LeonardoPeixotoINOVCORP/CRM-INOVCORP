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
        Schema::create('deals', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('entity_id')->nullable()->constrained('entities')->nullOnDelete();
            $table->foreignId('person_id')->nullable()->constrained('people')->nullOnDelete();
            $table->foreignId('stage_id')->constrained('deal_stages');
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('value', 12, 2)->default(0);
            $table->integer('probability')->default(50);
            $table->date('expected_close_date')->nullable();
            $table->text('notes')->nullable();
            $table->string('proposal_file')->nullable();
            $table->timestamp('proposal_sent_at')->nullable();
            $table->enum('follow_up_status', ['none', 'active', 'paused', 'stopped'])->default('none');
            $table->timestamp('next_follow_up_at')->nullable();
            $table->integer('follow_up_count')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deals');
    }
};
