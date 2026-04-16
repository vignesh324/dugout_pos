<div class="modal-dialog" role="document">
    <div class="modal-content">

        {!! Form::model($data, [
            'url' => $route,
            'method' => $method,
            'id' => 'coupon_form',
        ]) !!}

        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal">
                <span>&times;</span>
            </button>
            <h4 class="modal-title">
                {{ isset($data) ? __('lang_v1.edit_coupon') : __('lang_v1.add_coupon') }}
            </h4>
        </div>

        <div class="modal-body">
            <div class="row">

                {{-- Name --}}
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('name', 'Name :*') !!}
                        {!! Form::text('name', old('name', $data->name ?? null), [
                            'class' => 'form-control',
                            'required',
                            'placeholder' => 'Name',
                        ]) !!}
                    </div>
                </div>

                {{-- Code --}}
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('code', 'Code :*') !!}
                        {!! Form::text('code', old('code', $data->code ?? null), [
                            'class' => 'form-control',
                            'required',
                            'placeholder' => 'Code',
                        ]) !!}
                    </div>
                </div>

                @php
                    $default_location = null;
                    if (count($business_locations) == 1) {
                        $default_location = array_key_first($business_locations->toArray());
                    }
                @endphp
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('coupon_locations', __('business.business_locations') . ':') !!}
                        {!! Form::select('coupon_locations[]', $business_locations, $default_location, [
                            'class' => 'form-control select2',
                            'multiple',
                            'id' => 'coupon_locations',
                        ]) !!}
                    </div>
                </div>

                {{-- Coupon Type --}}
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('coupon_type', __('sale.coupon_type') . ':*') !!}
                        {!! Form::select(
                            'coupon_type',
                            ['1' => __('lang_v1.fixed'), '2' => __('lang_v1.percentage')],
                            old('coupon_type', $data->coupon_type ?? null),
                            ['class' => 'form-control select2', 'required', 'placeholder' => __('messages.please_select')],
                        ) !!}
                    </div>
                </div>

                {{-- Coupon Amount --}}
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('coupon_amount', __('sale.coupon_amount') . ':*') !!}
                        {!! Form::text('coupon_amount', old('coupon_amount', $data->coupon_amount ?? null), [
                            'class' => 'form-control input_number',
                            'required',
                            'placeholder' => __('sale.coupon_amount'),
                        ]) !!}
                    </div>
                </div>

                {{-- Minimum Amount --}}
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('minimum_purchase_amount', 'Minimum Purchase Amount :*') !!}
                        {!! Form::text(
                            'minimum_purchase_amount',
                            old('minimum_purchase_amount', $data->minimum_purchase_amount ?? null),
                            [
                                'class' => 'form-control',
                                'required',
                                'placeholder' => 'Min Purchase Amount',
                            ],
                        ) !!}
                    </div>
                </div>

                {{-- Maximum Amount --}}
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('maximum_discount', 'Maximum Discount :*') !!}
                        {!! Form::text('maximum_discount', old('maximum_discount', $data->maximum_discount ?? null), [
                            'class' => 'form-control',
                            'required',
                            'placeholder' => 'Max Discount Amount',
                        ]) !!}
                    </div>
                </div>

                {{-- Start Date --}}
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('starts_at', __('lang_v1.starts_at') . ':*') !!}
                        <div class="input-group">
                            <span class="input-group-addon">
                                <i class="fa fa-calendar"></i>
                            </span>
                            {!! Form::text(
                                'starts_at',
                                isset($data->starts_at) ? @format_datetime($data->starts_at) : @format_datetime('now'),
                                [
                                    'class' => 'form-control coupon_date',
                                    'readonly',
                                    'required',
                                ],
                            ) !!}
                        </div>
                    </div>
                </div>

                {{-- End Date --}}
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('ends_at', __('lang_v1.ends_at') . ':*') !!}
                        <div class="input-group">
                            <span class="input-group-addon">
                                <i class="fa fa-calendar"></i>
                            </span>
                            {!! Form::text('ends_at', isset($data->ends_at) ? @format_datetime($data->ends_at) : @format_datetime('now'), [
                                'class' => 'form-control coupon_date',
                                'readonly',
                                'required',
                            ]) !!}
                        </div>
                    </div>
                </div>

                {{-- Usage Limit --}}
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('usage_limit', 'Maximum Usage :*') !!}
                        {!! Form::text('usage_limit', old('usage_limit', $data->usage_limit ?? null), [
                            'class' => 'form-control',
                            'required',
                        ]) !!}
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('type', 'Type of Coupon:') !!}
                        {!! Form::select('type', ['1' => 'Influencer', '2' => 'Corporate'], old('type', $data->type ?? null), [
                            'class' => 'form-control',
                            'placeholder' => __('messages.please_select'),
                        ]) !!}
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('influencer_id', 'Influencer :') !!}
                        {!! Form::select('influencer_id', $influencers, old('influencer_id', $data->influencer_id ?? null), [
                            'class' => 'form-control select2',
                            'placeholder' => __('messages.please_select'),
                        ]) !!}
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('description', 'Description :') !!}
                        {!! Form::textArea('description', old('description', $data->description ?? null), [
                            'class' => 'form-control',
                        ]) !!}
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('notes', 'Notes :') !!}
                        {!! Form::textArea('notes', old('notes', $data->notes ?? null), [
                            'class' => 'form-control',
                        ]) !!}
                    </div>
                </div>

                {{-- Active --}}
                <div class="col-md-6">
                    <div class="form-group" style="margin-top: 25px;">
                        <label>
                            {!! Form::checkbox('is_active', 1, old('is_active', $data->is_active ?? true), ['class' => 'input-icheck']) !!}
                            <strong>@lang('lang_v1.is_active')</strong>
                        </label>
                    </div>
                </div>

            </div>
        </div>

        <div class="modal-footer">
            <button type="submit" class="tw-dw-btn tw-dw-btn-primary tw-text-white">
                @lang('messages.save')
            </button>
            <button type="button" class="tw-dw-btn tw-dw-btn-neutral tw-text-white" data-dismiss="modal">
                @lang('messages.close')
            </button>
        </div>

        {!! Form::close() !!}
    </div>
</div>
