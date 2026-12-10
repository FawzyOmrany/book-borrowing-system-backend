<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'order_id',
        'type',
        'title',
        'body',
        'is_read',
    ];

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
        ];
    }

    // Recipient user
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Optional related order
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}