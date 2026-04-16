<?php

namespace App\Utils;

use App\Coupon;
use App\CouponUsage;
use Carbon\Carbon;

class CouponUtil extends Util
{
    /**
     * Validate coupon
     */
    public function validateCoupon($coupon_code, $business_id, $total, $location_id)
    {
        $now = \Carbon::now()->toDateTimeString();

        $coupon = Coupon::where('business_id', $business_id)
            ->where('code', $coupon_code)
            ->where('is_active', 1)
            ->where(function ($q) use ($now) {
                $q->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', $now);
            })
            ->first();

        if (!$coupon) {
            return [
                'success' => false,
                'msg' => __('sale.invalid_coupon'),
            ];
        }

        // ✅ Location validation
        if ($coupon->coupon_locations()->exists()) {
            $isValidLocation = $coupon->coupon_locations()
                ->where('coupon_locations.location_id', $location_id)
                ->exists();

            if (!$isValidLocation) {
                return [
                    'success' => false,
                    'msg' => __('sale.not_applicable_for_location'),
                ];
            }
        }

        // ✅ Usage limit validation
        if (!empty($coupon->usage_limit) || $coupon->usage_limit > 0) {
            $usage_count = CouponUsage::where('coupon_id', $coupon->id)
                ->where('business_id', $business_id)
                ->where('user_id', auth()->user()->id)
                ->count();

            if ($usage_count >= $coupon->usage_limit) {
                return [
                    'success' => false,
                    'msg' => 'Coupon usage limit has been exceeded.',
                ];
            }
        }

        // ✅ Minimum purchase validation
        if (
            !empty($coupon->minimum_purchase_amount) &&
            $total < $coupon->minimum_purchase_amount
        ) {
            return [
                'success' => false,
                'msg' => __('sale.minimum_purchase_not_met', [
                    'amount' => number_format($coupon->minimum_purchase_amount, 2)
                ]),
            ];
        }

        return [
            'success' => true,
            'coupon' => $coupon,
        ];
    }

    /**
     * Calculate discount
     */
    public function calculateDiscount($coupon, $total)
    {
        if ($coupon->coupon_type == 2) {
            $discount = ($total * $coupon->coupon_amount) / 100;
        } else {
            $discount = $coupon->coupon_amount;
        }

        if ($coupon->maximum_discount && $discount > $coupon->maximum_discount) {
            $discount = $coupon->maximum_discount;
        }

        return round($discount, 2);
    }

    /**
     * Track coupon usage
     */
    public function trackCouponUsage($coupon_id, $user_id, $transaction_id, $business_id)
    {
        // dd('audhahdajdkadka');
        CouponUsage::create([
            'coupon_id' => $coupon_id,
            'user_id' => $user_id,
            'transaction_id' => $transaction_id,
            'business_id' => $business_id,
        ]);

        // Update used_count in coupon table
        $coupon = Coupon::find($coupon_id);
        if ($coupon) {
            $coupon->increment('used_count');
        }
    }
}
