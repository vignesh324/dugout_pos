<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    use HasFactory;
    protected $table = 'coupon';
    protected $guarded = [];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public static function forDropdown($business_id, $show_none = false)
    {
        $coupons = Coupon::where('business_id', $business_id)
            ->orderBy('code', 'asc')
            ->pluck('code', 'id');

        if ($show_none) {
            $coupons->prepend(__('lang_v1.none'), '');
        }

        return $coupons;
    }

    public function coupon_locations()
    {
        return $this->belongsToMany(\App\BusinessLocation::class, 'coupon_locations', 'coupon_id', 'location_id');
    }

    public function coupon_usage()
    {
        return $this->hasMany(CouponUsage::class);
    }

    public function influencer()
    {
        return $this->belongsTo(Influencer::class);
    }
}
