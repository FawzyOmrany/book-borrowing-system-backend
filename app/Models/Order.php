<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany ; 
use Illuminate\Database\Eloquent\Relations\BelongsTo ;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;


    protected $fillable = [
        'user_id',
        'order_status',
        'payment_status',
        'payment_method',
        'account_name',
        'payment_code',
        'location',
        'total_price',
    ];

    protected $casts = [
        'total_price' => 'decimal:2', 
    ] ; 

    // An order belongs to one user
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // An order has many line items
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    // Notifications linked to this order 
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }
}
