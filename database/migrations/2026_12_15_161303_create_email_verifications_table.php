<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_verifications', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();

            $table->string('code_hash');

            $table->timestamp('expires_at');
            //expires_at: يمنع استخدام رمز قديم.
            $table->unsignedTinyInteger('attempts')->default(0);
            //attempts: يحد من تخمين الرمز.
            $table->timestamp('last_sent_at')->nullable();
            // last_sent_at: يساعدنا على منع إرسال عدد كبير من الرسائل خلال فترة قصيرة
            $table->timestamps();

            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_verifications');
    }
};
