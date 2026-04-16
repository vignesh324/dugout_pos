<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Influencer extends Model
{
    use HasFactory;
    protected $table = 'influencers';
    protected $guarded = [];

    public static function forDropdown($business_id, $show_none = false)
    {
        $influencers = Influencer::where('business_id', $business_id)
        ->where('is_active', 1)
            ->orderBy('name', 'asc')
            ->pluck('name', 'id');

        if ($show_none) {
            $influencers->prepend(__('lang_v1.none'), '');
        }

        return $influencers;
    }

    public function coupons()
    {
        return $this->hasMany(Coupon::class);
    }
}
