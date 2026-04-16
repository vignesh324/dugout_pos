@extends('layouts.app')
@section('title', __('report.stock_report'))

@section('content')

    <section class="content-header">
        <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">
            {{ __('report.stock_report') }}
        </h1>
    </section>

    <section class="content">
        <div class="row">
            <div class="col-md-12">
                @component('components.filters', ['title' => __('report.filters')])
                    {!! Form::open([
                        'url' => action([\App\Http\Controllers\ReportController::class, 'getStockReport']),
                        'method' => 'get',
                        'id' => 'stock_report_filter_form',
                    ]) !!}
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('location_id', __('purchase.business_location') . ':') !!}
                            {!! Form::select('location_id', $business_locations, null, [
                                'class' => 'form-control select2',
                                'style' => 'width:100%',
                            ]) !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('category_id', __('category.category') . ':') !!}
                            {!! Form::select('category', $categories, null, [
                                'placeholder' => __('messages.all'),
                                'class' => 'form-control select2',
                                'style' => 'width:100%',
                                'id' => 'category_id',
                            ]) !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('sub_category_id', __('product.sub_category') . ':') !!}
                            {!! Form::select('sub_category', [], null, [
                                'placeholder' => __('messages.all'),
                                'class' => 'form-control select2',
                                'style' => 'width:100%',
                                'id' => 'sub_category_id',
                            ]) !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('brand', __('product.brand') . ':') !!}
                            {!! Form::select('brand', $brands, null, [
                                'placeholder' => __('messages.all'),
                                'class' => 'form-control select2',
                                'style' => 'width:100%',
                            ]) !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('unit', __('product.unit') . ':') !!}
                            {!! Form::select('unit', $units, null, [
                                'placeholder' => __('messages.all'),
                                'class' => 'form-control select2',
                                'style' => 'width:100%',
                            ]) !!}
                        </div>
                    </div>
                    @if ($show_manufacturing_data)
                        <div class="col-md-3">
                            <div class="form-group">
                                <br>
                                <div class="checkbox">
                                    <label>
                                        {!! Form::checkbox('only_mfg', 1, false, ['class' => 'input-icheck', 'id' => 'only_mfg_products']) !!} {{ __('manufacturing::lang.only_mfg_products') }}
                                    </label>
                                </div>
                            </div>
                        </div>
                    @endif
                    {!! Form::close() !!}
                @endcomponent
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                @component('components.widget', ['class' => 'box-solid'])
                    <table class="table table-bordered table-striped" id="stock_report_table">
                        <thead>
                            <tr>
                                <th>@lang('messages.action')</th>
                                <th>SKU</th>
                                <th>@lang('business.product')</th>
                                <th>@lang('product.category')</th>
                                <th>@lang('sale.location')</th>
                                <th>@lang('purchase.unit_selling_price')</th>
                                <th>@lang('report.current_stock')</th>

                                @can('view_product_stock_value')
                                    <th class="stock_price">@lang('lang_v1.total_stock_price')<br><small>(@lang('lang_v1.by_purchase_price'))</small></th>
                                    <th>@lang('lang_v1.total_stock_price')<br><small>(@lang('lang_v1.by_sale_price'))</small></th>
                                    <th>@lang('lang_v1.potential_profit')</th>
                                @endcan

                                <th>@lang('report.total_unit_sold')</th>
                                <th>@lang('lang_v1.total_unit_transfered')</th>
                                <th>@lang('lang_v1.total_unit_adjusted')</th>
                            </tr>
                        </thead>

                        <tfoot>
                            <tr class="bg-gray font-17 text-center footer-total">
                                <td colspan="{{ auth()->user()->can('view_product_stock_value') ? 7 : 7 }}">
                                    <strong>@lang('sale.total'):</strong>
                                </td>

                                @can('view_product_stock_value')
                                    <td class="footer_total_stock_price"></td>
                                    <td class="footer_stock_value_by_sale_price"></td>
                                    <td class="footer_potential_profit"></td>
                                @endcan

                                <td class="footer_total_sold"></td>
                                <td class="footer_total_transfered"></td>
                                <td class="footer_total_adjusted"></td>
                            </tr>
                        </tfoot>
                    </table>
                @endcomponent
            </div>
        </div>
    </section>
@endsection

@section('javascript')
    <script>
        let stock_report_cols = [{
                data: 'action',
                orderable: false,
                searchable: false
            },
            {
                data: 'sku',
                name: 'variations.sub_sku'
            },
            {
                data: 'product',
                name: 'p.name'
            },
            {
                data: 'category_name',
                name: 'c.name'
            },
            {
                data: 'location_name',
                name: 'l.name'
            },
            {
                data: 'unit_price',
                name: 'variations.sell_price_inc_tax'
            },
            {
                data: 'stock',
                searchable: false
            }
        ];

        @if (auth()->user()->can('view_product_stock_value'))
            stock_report_cols.push({
                data: 'stock_price',
                searchable: false
            }, {
                data: 'stock_value_by_sale_price',
                searchable: false,
                orderable: false
            }, {
                data: 'potential_profit',
                searchable: false,
                orderable: false
            });
        @endif

        stock_report_cols.push({
            data: 'total_sold',
            searchable: false
        }, {
            data: 'total_transfered',
            searchable: false
        }, {
            data: 'total_adjusted',
            searchable: false
        });

        let stock_report_table = $('#stock_report_table').DataTable({
            processing: true,
            serverSide: true,
            scrollY: "75vh",
            scrollX: true,
            scrollCollapse: true,
            order: [
                [1, 'asc']
            ],
            ajax: {
                url: "{{ route('consolidated.stock_branch_report') }}",
                data: function(d) {
                    d.location_id = $('#location_id').val();
                    d.category_id = $('#category_id').val();
                    d.sub_category_id = $('#sub_category_id').val();
                    d.brand_id = $('#brand').val();
                    d.unit_id = $('#unit').val();
                    d.only_mfg_products = $('#only_mfg_products').is(':checked') ? 1 : 0;
                }
            },
            columns: stock_report_cols,

            footerCallback: function(row, data) {
                let sold = 0,
                    transfer = 0,
                    adjust = 0,
                    stock_price = 0,
                    sale_price = 0,
                    profit = 0;

                data.forEach(r => {
                    sold += $(r.total_sold).data('orig-value') || 0;
                    transfer += $(r.total_transfered).data('orig-value') || 0;
                    adjust += $(r.total_adjusted).data('orig-value') || 0;

                    if (r.stock_price) {
                        stock_price += $(r.stock_price).data('orig-value') || 0;
                        sale_price += $(r.stock_value_by_sale_price).data('orig-value') || 0;
                        profit += $(r.potential_profit).data('orig-value') || 0;
                    }
                });

                $('.footer_total_sold').html(__currency_trans_from_en(sold, false));
                $('.footer_total_transfered').html(__currency_trans_from_en(transfer, false));
                $('.footer_total_adjusted').html(__currency_trans_from_en(adjust, false));
                $('.footer_total_stock_price').html(__currency_trans_from_en(stock_price));
                $('.footer_stock_value_by_sale_price').html(__currency_trans_from_en(sale_price));
                $('.footer_potential_profit').html(__currency_trans_from_en(profit));
            }
        });

        $('#stock_report_filter_form select, #only_mfg_products').on('change', function() {
            stock_report_table.ajax.reload();
        });

        function goToStockHistory(url) {
            $.ajax({
                url: url,
                type: 'GET',
                dataType: 'json',
                beforeSend: function() {
                    // optional loader
                    $('.page-loader').show();
                },
                success: function(response) {
                    if (response.success) {
                        // redirect after successful ajax validation
                        window.location.href = response.redirect_url ?? url;
                    } else {
                        toastr.error(response.msg ?? 'Unable to load stock history');
                    }
                },
                error: function(xhr) {
                    toastr.error('Something went wrong');
                },
                complete: function() {
                    $('.page-loader').hide();
                }
            });
        }
    </script>
@endsection
