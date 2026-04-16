<!-- Edit coupon Modal -->
<div class="modal fade" tabindex="-1" role="dialog" id="posEditCouponModal">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span
                        aria-hidden="true">&times;</span></button>
                <h4 class="modal-title">
                    @lang('sale.coupon')
                </h4>
            </div>
            <div class="modal-body">
                <div class="row @if (!$is_coupon_enabled) hide @endif">
                    <div class="col-md-12">
                        <h4 class="modal-title">@lang('sale.edit_coupon'):</h4>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            {!! Form::label('coupon_code', __('sale.coupon') . ':*') !!}

                            {!! Form::text('coupon_code', @$transaction->coupon_code, [
                                'class' => 'form-control',
                                'id' => 'coupon_code',
                                'required',
                            ]) !!}
                        </div>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="tw-dw-btn tw-dw-btn-primary tw-text-white"
                        id="posEditCouponModalUpdate">Apply Coupon</button>
                    <button type="button" class="tw-dw-btn tw-dw-btn-neutral tw-text-white"
                        data-dismiss="modal">@lang('messages.cancel')</button>
                </div>
            </div><!-- /.modal-content -->
        </div><!-- /.modal-dialog -->
    </div><!-- /.modal -->
