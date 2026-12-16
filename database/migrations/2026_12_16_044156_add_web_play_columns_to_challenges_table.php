<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('challenges', function (Blueprint $table) {
            // Unguessable share-link id, so links can't be enumerated.
            $table->string('token', 40)->nullable()->unique()->after('id');
            $table->foreignId('quiz_id')->nullable()->after('slug')->constrained()->nullOnDelete();
            // A received challenge points at the sender's row, where its score lands.
            $table->foreignId('source_challenge_id')->nullable()->after('user_id')->constrained('challenges')->nullOnDelete();
            // The sender's exact run, replayed for the friend.
            $table->json('question_sequence')->nullable()->after('total');
            $table->json('reference_note_sequence')->nullable()->after('question_sequence');
            $table->string('sound')->nullable()->after('reference_note_sequence');
        });

        DB::table('challenges')->whereNull('token')->orderBy('id')->each(function (object $challenge): void {
            DB::table('challenges')->where('id', $challenge->id)->update(['token' => Str::random(32)]);
        });

        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->foreignId('challenge_id')->nullable()->after('quiz_id')->constrained()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('challenge_id');
        });

        Schema::table('challenges', function (Blueprint $table) {
            $table->dropConstrainedForeignId('quiz_id');
            $table->dropConstrainedForeignId('source_challenge_id');
            $table->dropUnique(['token']);
            $table->dropColumn(['token', 'question_sequence', 'reference_note_sequence', 'sound']);
        });
    }
};
