<div class="modal-dialog" role="document">
    <div class="modal-content">
        {!! Form::model($data, [
            'url' => $route,
            'method' => $method,
            'id' => 'influencer_form',
        ]) !!}

        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal">
                <span>&times;</span>
            </button>
            <h4 class="modal-title">
                {{ isset($data->id) ? 'Edit Influencer' : 'Add Influencer' }}
            </h4>
        </div>

        <div class="modal-body">
            <div class="row">
                <div class="col-md-12">
                    <div class="form-group">
                        {!! Form::label('name', 'Name :*') !!}
                        {!! Form::text('name', old('name', $data->name ?? null), [
                            'class' => 'form-control',
                            'required',
                            'placeholder' => 'Influencer Name',
                        ]) !!}
                    </div>
                </div>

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
