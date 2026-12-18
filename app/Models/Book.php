<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo ; 
use Illuminate\Database\Eloquent\Relations\HasMany ;
use Illuminate\Database\Eloquent\Relations\BelongsToMany ;
use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    use HasFactory;

    protected $fillable = [
        'title' ,
        'category_id' ,
        'author' , 
        'pages' , 
        'available_quantity' , 
        'price' , 
        'borrow_days' , 
        'description' , 
        'image' ,
        ] ; 

    protected $casts = [
        'available_quantity' => 'integer' , 
        'price' => 'decimal:2' , 
        'borrow_days' => 'integer' , 
        'pages'=>'integer' , 
    ];    

    // a book belong to one category 
    public function category(): BelongsTo {
        return $this->belongsTo(Category::class ) ; 
    }

    // a book can appear in many order item 
    public function orderItems () : HasMany {
        return $this->hasMany(OrderItem::class ) ; 
    }

    // Users who favorited this book 
    public function favoritedByUsers() : BelongsToMany {
        return $this->belongsToMany(User::class)->withTimestamps() ; 
    }

    

}
