<?php

namespace Webkul\Dealer\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Webkul\Dealer\Database\Factories\DealerFactory;
use Webkul\ShopManagement\Models\Shop;

class Dealer extends Authenticatable
{
    use HasFactory, Notifiable;

    protected static function newFactory(): Factory
    {
        return DealerFactory::new();
    }

    protected $table = 'dealers';

    protected $fillable = [
        'name',
        'email',
        'mobile',
        'password',
        'shop_name',
        'address',
        'shop_id',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }
}
