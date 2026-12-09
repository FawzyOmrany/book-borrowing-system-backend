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
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('title',255) ; 
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete() ; 
            $table->string('author' , 255 ) ;
            $table->unsignedInteger('available_quantity') ; 
            $table->decimal('price',8,2)->unsigned() ;
            $table->unsignedInteger('borrow_days' )->default(14) ;   
            $table->text('description')->nullable() ; 
            $table->string('image')->nullable()      ; 
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
