
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pending_registrations', function (Blueprint $table) {
            $table->id();

            // بيانات التسجيل
            $table->string('name', 255);
            $table->string('email', 255)->unique();
            $table->string('phone', 30)->unique();

            // كلمة المرور تكون مشفرة باستخدام Hash
            $table->string('password');

            // بيانات التحقق
            $table->string('code_hash');
            $table->timestamp('expires_at');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('last_sent_at')->nullable();

            $table->timestamps();

            // لتنظيف التسجيلات المنتهية بكفاءة
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pending_registrations');
    }
};
