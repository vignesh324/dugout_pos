<?php

namespace App\Http\Controllers;

use App\Influencer;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class InfluencerController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $influencers = Influencer::select(['id', 'name', 'is_active', 'created_at']);

            return DataTables::of($influencers)
                ->editColumn('is_active', function ($row) {
                    return $row->is_active == 1
                        ? '<span class="label bg-green">Active</span>'
                        : '<span class="label bg-red">Inactive</span>';
                })
                ->editColumn('created_at', function ($row) {
                    return $row->created_at->format('Y-m-d');
                })
                ->addColumn('row_select', function ($row) {
                    return  '<input type="checkbox" class="row-select" value="' . $row->id . '">';
                })
                ->addColumn(
                    'action',
                    '<button data-href="{{action(\'App\Http\Controllers\InfluencerController@edit\', [$id])}}" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline tw-dw-btn-primary btn-modal" data-container=".influencer_modal"><i class="glyphicon glyphicon-edit"></i> @lang("messages.edit")</button>
                        &nbsp;
                        <button data-href="{{action(\'App\Http\Controllers\InfluencerController@destroy\', [$id])}}" class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-xs tw-dw-btn-error delete_influencer_button"><i class="glyphicon glyphicon-trash"></i> @lang("messages.delete")</button>
                        @if($is_active != 1)
                            &nbsp;
                            <button data-href="{{action(\'App\Http\Controllers\InfluencerController@activate\', [$id])}}" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline tw-dw-btn-accent activate-influencer"><i class="fa fa-circle-o"></i> @lang("lang_v1.reactivate")</button>
                        @endif
                        '
                )
                ->rawColumns(['row_select', 'is_active', 'action'])
                ->make(true);
        }

        return view('influencer.index');
    }

    public function create()
    {
        $data = new Influencer();
        $route = route('influencer.store');
        $method = 'post';

        return view('influencer.create_edit', compact('data', 'route', 'method'));
    }

    public function store(Request $request)
    {
        $this->validate($request, [
            'name' => 'required|string|max:255',
        ]);
        $business_id = request()->session()->get('user.business_id');

        try {
            $influencer = new Influencer();
            $influencer->name=$request->name;
            $influencer->is_active=$request->is_active ? 1 : 0;
            $influencer->business_id=$business_id;
            $influencer->created_by=auth()->id();
            $influencer->save();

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

    public function edit($id)
    {
        $data = Influencer::findOrFail($id);
        $route = route('influencer.update', $id);
        $method = 'put';

        return view('influencer.create_edit', compact('data', 'route', 'method'));
    }

    public function update(Request $request, $id)
    {
        $this->validate($request, [
            'name' => 'required|string|max:255',
        ]);
        $business_id = request()->session()->get('user.business_id');

        try {
            $influencer = Influencer::findOrFail($id);
            $influencer->name=$request->name;
            $influencer->is_active=$request->is_active ? 1 : 0;
            $influencer->business_id=$business_id;
            $influencer->updated_by=auth()->id();
            $influencer->save();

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

    public function destroy($id)
    {
        try {
            Influencer::findOrFail($id)->delete();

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
        // if (! auth()->user()->can('coupon.access')) {
        //     abort(403, 'Unauthorized action.');
        // }
        try {
            if (! empty($request->input('selected_influencers'))) {
                $business_id = $request->session()->get('user.business_id');

                $selected_influencers = explode(',', $request->input('selected_influencers'));

                DB::beginTransaction();

                Influencer::where('business_id', $business_id)
                    ->whereIn('id', $selected_influencers)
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

        return redirect()->back()->with(['is_active' => $output]);
    }

    /**
     * Activates the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function activate($id)
    {
        // if (! auth()->user()->can('coupon.access')) {
        //     abort(403, 'Unauthorized action.');
        // }

        if (request()->ajax()) {
            try {
                $business_id = request()->session()->get('user.business_id');
                Influencer::where('id', $id)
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
