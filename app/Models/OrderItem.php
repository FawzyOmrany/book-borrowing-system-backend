<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'book_id',
        'quantity',
        'unit_price',
        'return_date',
        'is_returned',

        
    ];

    protected $casts =  [
            'quantity' => 'integer',
            'return_date' => 'date',
            'returned' => 'boolean',
            'returned_at' => 'datetime',
            
        ];
    

    // An order item belongs to one order
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    // An order item references one book
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}
