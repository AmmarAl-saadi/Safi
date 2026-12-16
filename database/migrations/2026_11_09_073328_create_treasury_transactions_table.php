<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treasury_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // in (إيداع), out (سحب)
            $table->decimal('amount', 12, 3);
            $table->string('payment_method')->default('cash'); // cash (كاش), cheque (شيك)
            $table->string('cheque_number')->nullable(); // رقم الشيك
            $table->date('cheque_due_date')->nullable(); // تاريخ استحقاق الشيك
            $table->string('status')->default('completed'); // completed (محصل/نافذ), pending (تحت التحصيل/معلق)
            $table->string('category')->default('manual'); // sale, purchase, expense, income, capital, manual
            $table->unsignedBigInteger('related_id')->nullable(); // sale_id or purchase_id etc
            $table->string('title'); // وصف/عنوان الحركة
            $table->date('date')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('type');
            $table->index('payment_method');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treasury_transactions');
    }
};
