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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete() ; 
            $table->enum('order_status',['Preparing','Sent','Received'])->default('Preparing') ; 
            $table->enum('payment_status', ['Unpaid', 'Paid'])->default('Unpaid'); 
            $table->enum('payment_method',['Sham_cash','Syriatel_cash']) ; 
            $table->text('payment_details')->nullable() ;
            $table->text('location') ; 
            $table->decimal('total_price' , 8 , 2 )->unsigned() ; 
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
