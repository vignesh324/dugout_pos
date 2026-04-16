@extends('layouts.app')
@section('title', __('Stock Report'))

@section('content')
    <section class="content-header">
        <h1>{{ __('Stock Report') }}</h1>
    </section>

    <section class="content">
        <div class="row">
            <div class="col-md-12">
                @component('components.filters', [
                    'title' => __('Filters'),
                    'class' => 'box-primary',
                ])
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('stock_movement_location_filter', __('Location') . ':') !!}
                            {!! Form::select('stock_movement_location_filter', $locations, null, [
                                'class' => 'form-control select2',
                                'style' => 'width:100%',
                                'placeholder' => __('All'),
                            ]) !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('stock_movement_date_filter', __('Date range') . ':') !!}
                            {!! Form::text('stock_movement_date_filter', null, [
                                'placeholder' => __('Select a date range'),
                                'class' => 'form-control',
                                'id' => 'stock_movement_date_filter',
                                'readonly',
                            ]) !!}
                        </div>
                    </div>
                @endcomponent
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                <div class="box">
                    <div class="box-header">
                        <h3 class="box-title">{{ __('Stock Report') }}</h3>
                    </div>
                    <div class="box-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" id="stock_movement_report_table">
                                <thead>
                                    <tr>
                                        <th>Category</th>
                                        @foreach ($locations as $location)
                                            <th>{{ $location }}</th>
                                        @endforeach
                                        <th>{{ __('Total') }}</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('javascript')
    <script type="text/javascript">
        $(document).ready(function() {
            $('#stock_movement_date_filter').daterangepicker({
                ranges: ranges,
                autoUpdateInput: false,
                locale: {
                    cancelLabel: LANG.clear,
                    applyLabel: LANG.apply,
                    format: moment_date_format
                }
            });

            $('#stock_movement_date_filter').on('apply.daterangepicker', function(ev, picker) {
                $(this).val(picker.startDate.format(moment_date_format) + ' ~ ' + picker.endDate.format(
                    moment_date_format));
                stock_movement_report_table.ajax.reload();
            });

            $('#stock_movement_date_filter').on('cancel.daterangepicker', function(ev, picker) {
                $(this).val('');
                stock_movement_report_table.ajax.reload();
            });

            $('#stock_movement_location_filter').change(function() {
                stock_movement_report_table.ajax.reload();
            });

            var stock_movement_report_table = $('#stock_movement_report_table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('consolidated.stock_report') }}",
                    data: function(d) {
                        var start = '';
                        var end = '';
                        if ($('#stock_movement_date_filter').val()) {
                            start = $('input#stock_movement_date_filter').data('daterangepicker')
                                .startDate.format('YYYY-MM-DD');
                            end = $('input#stock_movement_date_filter').data('daterangepicker').endDate
                                .format('YYYY-MM-DD');
                        }
                        d.start_date = start;
                        d.end_date = end;
                        d.location_id = $('#stock_movement_location_filter').val();
                    }
                },
                columns: [{
                        data: 'category',
                        name: 'category'
                    },
                    @foreach ($locations as $id => $location)
                        {
                            data: 'locations.{{ $location }}',
                            name: 'locations.{{ $location }}',
                            render: function(data) {
                                return __currency_trans_from_en(data, true);
                            }
                        },
                    @endforeach {
                        data: 'total',
                        name: 'total',
                        render: function(data) {
                            return '<strong>' + __currency_trans_from_en(data, true) + '</strong>';
                        }
                    }
                ],
                fnDrawCallback: function(oSettings) {
                    __currency_convert_recursively($('#stock_movement_report_table'));
                }
            });
        });
    </script>
@endsection
