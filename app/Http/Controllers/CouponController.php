<?php

namespace App\Http\Controllers;

use App\Brands;
use App\BusinessLocation;
use App\Category;
use App\Coupon;
use App\Influencer;
use App\SellingPriceGroup;
use Illuminate\Http\Request;
use App\Utils\Util;
use App\Utils\CouponUtil;
use Yajra\DataTables\Facades\DataTables;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CouponController extends Controller
{
    protected $commonUtil;
    protected $couponUtil;

    public function __construct(Util $commonUtil, CouponUtil $couponUtil)
    {
        $this->commonUtil = $commonUtil;
        $this->couponUtil = $couponUtil;
    }

    /**
     * Coupon list
     */
    public function index(Request $request)
    {
        if (!auth()->user()->can('coupon.access')) {
            abort(403, 'Unauthorized action.');
        }

        if ($request->ajax()) {
            $business_id = $request->session()->get('user.business_id');

            $coupons = Coupon::where('business_id', $business_id)
                ->select([
                    'id',
                    'name',
                    'code',
                    'coupon_type',
                    'coupon_amount',
                    'usage_limit',
                    'used_count',
                    'starts_at',
                    'ends_at',
                    'is_active'
                ]);
            // dd($coupons->get()->toArray());

            return DataTables::of($coupons)
                ->editColumn('coupon_amount', function ($row) {
                    return $row->coupon_type == 2
                        ? $row->coupon_amount . '%'
                        : $this->commonUtil->num_f($row->coupon_amount);
                })
                ->editColumn('coupon_type', function ($row) {
                    return $row->coupon_type == 1 ? 'Percentage' : 'Fixed Amount';
                })
                ->addColumn('row_select', function ($row) {
                    return  '<input type="checkbox" class="row-select" value="' . $row->id . '">';
                })
                ->editColumn('starts_at', function ($row) {
                    return $row->starts_at ? $this->commonUtil->format_date($row->starts_at) : '--';
                })
                ->editColumn('ends_at', function ($row) {
                    return $row->ends_at ? $this->commonUtil->format_date($row->ends_at) : '--';
                })
                ->editColumn('is_active', function ($row) {
                    return $row->is_active == 1
                        ? '<span class="label bg-green">Active</span>'
                        : '<span class="label bg-red">Inactive</span>';
                })
                ->addColumn(
                    'action',
                    '<button data-href="{{action(\'App\Http\Controllers\CouponController@edit\', [$id])}}" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline tw-dw-btn-primary btn-modal" data-container=".coupon_modal"><i class="glyphicon glyphicon-edit"></i> @lang("messages.edit")</button>
                        &nbsp;
                        <button data-href="{{action(\'App\Http\Controllers\CouponController@destroy\', [$id])}}" class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-xs tw-dw-btn-error delete_coupon_button"><i class="glyphicon glyphicon-trash"></i> @lang("messages.delete")</button>
                        @if($is_active != 1)
                            &nbsp;
                            <button data-href="{{action(\'App\Http\Controllers\CouponController@activate\', [$id])}}" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline tw-dw-btn-accent activate-coupon"><i class="fa fa-circle-o"></i> @lang("lang_v1.reactivate")</button>
                        @endif
                        '
                )
                ->rawColumns(['row_select', 'is_active', 'action'])
                ->make(true);
        }

        return view('coupon.index');
    }

    /**
     * Create coupon
     */
    public function create()
    {
        if (!auth()->user()->can('coupon.access')) {
            abort(403, 'Unauthorized action.');
        }
        $business_id = request()->session()->get('user.business_id');
        $data = new Coupon();
        $route = route('coupon.store');
        $method = 'post';
        //Get all business locations
        $business_locations = BusinessLocation::forDropdown($business_id);
        $influencers = Influencer::forDropdown($business_id);

        return view('coupon.create_edit')
            ->with(compact('data', 'route', 'method', 'business_locations', 'influencers'));
    }

    /**
     * Store coupon
     */
    public function store(Request $request)
    {
        if (!auth()->user()->can('coupon.access')) {
            abort(403, 'Unauthorized action.');
        }
        $this->validate($request, [
            'code' => Rule::unique('coupon', 'code')->where('business_id', $request->session()->get('user.business_id')),
            'minimum_purchase_amount' => 'required|numeric|gt:0',
            'maximum_discount' => 'required|numeric|gt:0',
            'coupon_amount' => 'required|numeric|gt:0',
            'usage_limit' => 'required|numeric|gt:0',
        ]);
        try {
            $business_id = $request->session()->get('user.business_id');

            $coupon = new Coupon();
            $coupon->name = $request->name;
            $coupon->code = $request->code;
            $coupon->coupon_type = $request->coupon_type;
            $coupon->coupon_amount = $request->coupon_amount;
            $coupon->minimum_purchase_amount = $request->minimum_purchase_amount;
            $coupon->maximum_discount = $request->maximum_discount;
            $coupon->usage_limit = $request->usage_limit;
            $coupon->starts_at = $request->starts_at ? $this->commonUtil->uf_date($request->input('starts_at'), true) : null;
            $coupon->ends_at = $request->ends_at ? $this->commonUtil->uf_date($request->input('ends_at'), true) : null;
            $coupon->business_id = $business_id;
            $coupon->is_active = $request->is_active ? 1 : 0;
            $coupon->influencer_id = $request->influencer_id;

            $coupon->type = $request->type;
            $coupon->influencer_name = $request->influencer_name;
            $coupon->notes = $request->notes;
            $coupon->description = $request->description;

            $coupon->save();

            //Add product locations
            $coupon_locations = $request->input('coupon_locations');
            if (! empty($coupon_locations)) {
                $coupon->coupon_locations()->sync($coupon_locations);
            }
            return [
                'success' => true,
                'msg' => __('lang_v1.added_success'),
            ];
        } catch (\Exception $e) {
            \Log::error($e);

            return [
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }
    }

    /**
     * Edit coupon
     */
    public function edit($id)
    {
        if (!auth()->user()->can('coupon.access')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');

        $data = Coupon::where('business_id', $business_id)
            ->find($id);

        $route = route('coupon.update', $id);
        $method = 'put';
        //Get all business locations
        $business_locations = BusinessLocation::forDropdown($business_id);
        $influencers = Influencer::forDropdown($business_id);

        return view('coupon.create_edit', compact('data', 'route', 'method', 'business_locations', 'influencers'));
    }

    /**
     * Update coupon
     */
    public function update(Request $request, $id)
    {
        // dd($request->all(),  );

        if (!auth()->user()->can('coupon.access')) {
            abort(403, 'Unauthorized action.');
        }
        $this->validate($request, [
            'code' => Rule::unique('coupon', 'code')->where('business_id', $request->session()->get('user.business_id'))->ignore($id),
            'minimum_purchase_amount' => 'required|numeric|gt:0',
            'maximum_discount' => 'required|numeric|gt:0',
            'coupon_amount' => 'required|numeric|gt:0',
            'usage_limit' => 'required|numeric|gt:0',
        ]);

        try {
            // dd($request->all());
            $business_id = $request->session()->get('user.business_id');

            $coupon = Coupon::where('business_id', $business_id)
                ->find($id);

            $coupon->name = $request->name;
            $coupon->code = $request->code;
            $coupon->coupon_type = $request->coupon_type;
            $coupon->coupon_amount = $request->coupon_amount;
            $coupon->minimum_purchase_amount = $request->minimum_purchase_amount;
            $coupon->maximum_discount = $request->maximum_discount;
            $coupon->usage_limit = $request->usage_limit;
            $coupon->starts_at = $request->starts_at ? $this->commonUtil->uf_date($request->input('starts_at'), true) : null;
            $coupon->ends_at = $request->ends_at ? $this->commonUtil->uf_date($request->input('ends_at'), true) : null;
            $coupon->is_active = $request->is_active ? 1 : 0;
            $coupon->location_id = $request->location_id;
            $coupon->business_id = $business_id;
            $coupon->influencer_id = $request->influencer_id;

            $coupon->type = $request->type;
            $coupon->influencer_name = $request->influencer_name;
            $coupon->notes = $request->notes;
            $coupon->description = $request->description;

            $coupon->save();

            $coupon_locations = ! empty($request->input('coupon_locations')) ?
                $request->input('coupon_locations') : [];

            $permitted_locations = auth()->user()->permitted_locations();
            //If not assigned location exists don't remove it
            if ($permitted_locations != 'all') {
                $existing_coupon_locations = $coupon->coupon_locations()->pluck('id');

                foreach ($existing_coupon_locations as $pl) {
                    if (! in_array($pl, $permitted_locations)) {
                        $coupon_locations[] = $pl;
                    }
                }
            }

            $coupon->coupon_locations()->sync($coupon_locations);

            return [
                'success' => true,
                'msg' => __('lang_v1.updated_success'),
            ];
        } catch (\Exception $e) {
            \Log::error($e);

            return [
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }
    }

    /**
     * Delete coupon
     */
    public function destroy($id)
    {
        if (!auth()->user()->can('coupon.access')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $business_id = request()->session()->get('user.business_id');

            Coupon::where('business_id', $business_id)
                ->where('id', $id)
                ->delete();

            return [
                'success' => true,
                'msg' => __('lang_v1.deleted_success'),
            ];
        } catch (\Exception $e) {
            \Log::error($e);

            return [
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }
    }

    /**
     * Mass deactivates discounts.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function massDeactivate(Request $request)
    {
        // dd($request->all());
        if (! auth()->user()->can('coupon.access')) {
            abort(403, 'Unauthorized action.');
        }
        try {
            if (! empty($request->input('selected_coupons'))) {
                $business_id = $request->session()->get('user.business_id');

                $selected_coupons = explode(',', $request->input('selected_coupons'));

                DB::beginTransaction();

                Coupon::where('business_id', $business_id)
                    ->whereIn('id', $selected_coupons)
                    ->update(['is_active' => 0]);

                DB::commit();
            }

            $output = [
                'success' => 1,
                'msg' => __('lang_v1.deactivated_success'),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());

            $output = [
                'success' => 0,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return redirect()->back()->with(['status' => $output]);
    }

    /**
     * Activates the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function activate($id)
    {
        if (! auth()->user()->can('coupon.access')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                $business_id = request()->session()->get('user.business_id');
                Coupon::where('id', $id)
                    ->where('business_id', $business_id)
                    ->update(['is_active' => 1]);

                $output = [
                    'success' => true,
                    'msg' => __('lang_v1.updated_success'),
                ];
            } catch (\Exception $e) {
                \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());

                $output = [
                    'success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }
}
