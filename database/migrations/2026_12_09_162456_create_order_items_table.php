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
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete(); 
            $table->foreignId('book_id')->constrained('books')->restrictOnDelete() ; 
            $table->unsignedInteger('quantity') ; 
            $table->decimal('unit_price' , 8 , 2)->unsigned() ; 
            $table->timestamp('return_date') ; 
            $table->boolean('returned')->default(false)  ; 
            $table->unique(['order_id' , 'book_id']) ; 
            $table->timestamps(); 
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
