<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('job_title')->nullable();
            $table->string('phone')->nullable();
            $table->decimal('salary', 12, 3)->default(0); // راتب أساسي شهري
            $table->date('hire_date')->nullable();
            $table->string('status')->default('active'); // active, on_leave, terminated
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('employee_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('type'); // salary (راتب), advance (سلفة), bonus (مكافأة), deduction (خصم)
            $table->decimal('amount', 12, 3);
            $table->date('date')->index();
            $table->string('payment_method')->default('cash'); // cash, cliq, cheque, bank
            $table->unsignedBigInteger('expense_id')->nullable(); // linked to expenses table
            $table->unsignedBigInteger('treasury_transaction_id')->nullable(); // linked to treasury_transactions table
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_transactions');
        Schema::dropIfExists('employees');
    }
};
