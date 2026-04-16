@extends('layouts.app')
@section('title', __('report.consolidated_sales_report'))

@section('content')

    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">{{ __('report.consolidated_sales_report') }}</h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="row">
            <div class="col-md-3 col-md-offset-7 col-xs-6">
                {{-- <div class="input-group">
                    <span class="input-group-addon bg-light-blue"><i class="fa fa-map-marker"></i></span>
                    <select class="form-control select2" id="profit_loss_location_filter">
                        @foreach ($business_locations as $key => $value)
                            <option value="{{ $key }}">{{ $value }}</option>
                        @endforeach
                    </select>
                </div> --}}
            </div>
            <div class="col-md-2 col-xs-6">
                <div class="form-group pull-right">
                    <div class="input-group">
                        <button type="button" class="tw-dw-btn tw-dw-btn-primary tw-text-white tw-dw-btn-sm"
                            id="_date_filter">
                            <span>
                                <i class="fa fa-calendar"></i> {{ __('messages.filter_by_date') }}
                            </span>
                            <i class="fa fa-caret-down"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-12">
                @component('components.widget', ['class' => 'box-primary'])
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped" id="consolidated_sales_report_table">
                            <thead>
                                <tr>
                                    <th>&nbsp;</th>
                                    @foreach ($locations as $dynamic_columns)
                                        <th>{{ $dynamic_columns }}</th>
                                    @endforeach
                                    <th>@lang('sale.total')</th>
                                </tr>
                            </thead>


                        </table>
                    </div>
                @endcomponent
            </div>
        </div>
    </section>
    <!-- /.content -->
    <div class="modal fade view_register" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
    </div>

@endsection

@section('javascript')
    <script>
        const dynamicLocations = Object.values(@json($locations));
        // console.log(dynamicLocations);

        let columns = [];
        // First static column (expand icon)
        columns.push({
            data: 'sales',
            name: 'sales',
            orderable: false,
            searchable: false,
            defaultContent: '',
        });
        // Dynamic location columns
        dynamicLocations.forEach(function(location) {
            columns.push({
                data: 'locations.' + location,
                name: location,
                orderable: false,
                searchable: false,
            });
        });
        // Total column
        columns.push({
            data: 'total',
            name: 'total',
            orderable: false,
            searchable: false,
        });

        //Sales Report
        consolidated_sales_report = $('table#consolidated_sales_report_table').DataTable({
            processing: true,
            serverSide: true,
            fixedHeader: false,
            aaSorting: [
                [1, 'desc']
            ],
            ajax: {
                url: "{{ route('consolidated.sales_report') }}",
                data: function(d) {
                    var start = '';
                    var end = '';
                    if ($('#_date_filter').data('daterangepicker')) {
                        start = $('#_date_filter').data('daterangepicker').startDate.format('YYYY-MM-DD');
                        end = $('#_date_filter').data('daterangepicker').endDate.format('YYYY-MM-DD');
                    }
                    d.start_date = start;
                    d.end_date = end;
                },
            },
            columns: columns,
        });

        // Array to track the ids of the details displayed rows
        var ppr_detail_rows = [];

        $('#consolidated_sales_report_table tbody').on('click', 'tr td.details-control', function() {
            var tr = $(this).closest('tr');
            var row = consolidated_sales_report.row(tr);
            var idx = $.inArray(tr.attr('id'), ppr_detail_rows);

            if (row.child.isShown()) {
                tr.removeClass('details');
                row.child.hide();

                // Remove from the 'open' array
                ppr_detail_rows.splice(idx, 1);
            } else {
                tr.addClass('details');

                row.child(show_child_payments(row.data())).show();

                // Add to the 'open' array
                if (idx === -1) {
                    ppr_detail_rows.push(tr.attr('id'));
                }
            }
        });

        // On each draw, loop over the `detailRows` array and show any child rows
        consolidated_sales_report.on('draw', function() {
            $.each(ppr_detail_rows, function(i, id) {
                $('#' + id + ' td.details-control').trigger('click');
            });
        });

        if ($('#_date_filter').length == 1) {
            $('#_date_filter').daterangepicker(dateRangeSettings, function(start, end) {
                $('#_date_filter span').html(
                    start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format)
                );
                consolidated_sales_report.ajax.reload();
            });
            $('#_date_filter').on('cancel.daterangepicker', function(ev, picker) {
                $('#_date_filter').html(
                    '<i class="fa fa-calendar"></i> {{ __('messages.filter_by_date') }}'
                );
                consolidated_sales_report.ajax.reload();
            });
        }
    </script>
@endsection
