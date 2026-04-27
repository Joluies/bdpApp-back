<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DailyClosing extends Model
{
    use HasFactory;

    protected $table = 'daily_closings';
    protected $primaryKey = 'id';
    protected $fillable = [
        'product_id',
        'closing_date',
        'opening_stock',
        'total_sold',
        'total_received',
        'closing_stock',
        'total_amount',
        'notes',
        'user_id',
    ];

    protected $casts = [
        'opening_stock' => 'integer',
        'total_sold' => 'integer',
        'total_received' => 'integer',
        'closing_stock' => 'integer',
        'total_amount' => 'decimal:2',
        'closing_date' => 'date',
    ];

    // Relaciones
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'idProducto');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Scopes
    public function scopeByProduct($query, $productId)
    {
        return $query->where('product_id', $productId);
    }

    public function scopeByDate($query, $date)
    {
        return $query->whereDate('closing_date', $date);
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('closing_date', [$startDate, $endDate]);
    }
}
