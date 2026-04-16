<?php

namespace App\Http\Controllers;

use App\Brands;
use App\BusinessLocation;
use App\Category;
use App\Product;
use App\SellingPriceGroup;
use App\TransactionPayment;
use App\TransactionSellLine;
use App\Unit;
use App\VariationLocationDetails;
use App\Utils\BusinessUtil;
use App\Utils\ModuleUtil;
use App\Utils\ProductUtil;
use App\Utils\TransactionUtil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;

class ConsolidatedReportController extends Controller
{
    /**
     * All Utils instance.
     */
    protected $transactionUtil;

    protected $productUtil;

    protected $moduleUtil;

    protected $businessUtil;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(TransactionUtil $transactionUtil, ProductUtil $productUtil, ModuleUtil $moduleUtil, BusinessUtil $businessUtil)
    {
        $this->transactionUtil = $transactionUtil;
        $this->productUtil = $productUtil;
        $this->moduleUtil = $moduleUtil;
        $this->businessUtil = $businessUtil;
    }

    public function salesReport(Request $request)
    {
        if (!auth()->user()->can('stock_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');
        $locations = BusinessLocation::where('business_id', $business_id)->pluck('name', 'id');

        if ($request->ajax()) {
            $start_date = $request->get('start_date');
            $end_date = $request->get('end_date');
            $location_id = $request->get('location_id');

            $paymentTypes = $this->transactionUtil->payment_types(null, true, $business_id);

            $custom_pay_keys = [
                'custom_pay_1',
                'custom_pay_2',
                'custom_pay_3',
                'custom_pay_4',
                'custom_pay_5',
                'custom_pay_6',
                'custom_pay_7',
            ];
            $paymentTypes = array_diff_key($paymentTypes, array_flip($custom_pay_keys));

            // Get payment data grouped by location and method
            $payments = TransactionPayment::join('transactions as t', 't.id', '=', 'transaction_payments.transaction_id')
                ->where('t.business_id', $business_id)
                ->where('t.type', 'sell')
                ->when($start_date && $end_date, function ($q) use ($start_date, $end_date) {
                    return $q->whereBetween('t.transaction_date', [$start_date, $end_date]);
                })
                ->when($location_id, function ($q) use ($location_id) {
                    return $q->where('t.location_id', $location_id);
                })
                ->select('t.location_id', 'transaction_payments.method', DB::raw('SUM(transaction_payments.amount) as amount'))
                ->groupBy('t.location_id', 'transaction_payments.method')
                ->get();

            $rows = [];

            // Sales total row
            $salesRow = ['sales' => 'Sales', 'locations' => [], 'total' => 0];
            foreach ($locations as $loc_id => $loc_name) {
                $amount = $payments->where('location_id', $loc_id)->sum('amount');
                $salesRow['locations'][$loc_name] = $amount;
                $salesRow['total'] += $amount;
            }
            $rows[] = $salesRow;

            // Payment method rows
            foreach ($paymentTypes as $method => $label) {
                $row = ['sales' => ucfirst($label), 'locations' => [], 'total' => 0];
                foreach ($locations as $loc_id => $loc_name) {
                    $amount = $payments->where('location_id', $loc_id)->where('method', $method)->sum('amount');
                    $row['locations'][$loc_name] = $amount;
                    $row['total'] += $amount;
                }
                $rows[] = $row;
            }

            return datatables()->of(collect($rows))
                ->addColumn('locations', function ($row) {
                    return $row['locations'];
                })
                ->addColumn('total', function ($row) {
                    return $row['total'];
                })
                ->editColumn('sales', function ($row) {
                    return $row['sales'];
                })
                ->make(true);
        }

        return view('report.consolidated_reports.sales-report', compact('locations'));
    }

    public function stockReport(Request $request)
    {
        if (!auth()->user()->can('stock_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');
        $locations = BusinessLocation::where('business_id', $business_id)->pluck('name', 'id');

        if ($request->ajax()) {
            $start_date = $request->get('start_date');
            $end_date = $request->get('end_date');
            $location_id = $request->get('location_id');

            // Get opening stock
            $openingStock = DB::table('variation_location_details as vld')
                ->join('product_variations as pv', 'pv.id', '=', 'vld.variation_id')
                ->join('products as p', 'p.id', '=', 'pv.product_id')
                ->join('purchase_lines as pl', 'p.id', '=', 'pl.product_id')
                ->where('p.business_id', $business_id)
                ->when($location_id, function ($q) use ($location_id) {
                    return $q->where('vld.location_id', $location_id);
                })
                ->select('vld.location_id', DB::raw('SUM(pl.quantity * pl.purchase_price_inc_tax) as opening_value'))
                ->groupBy('vld.location_id')
                ->get();

            // Get sales data
            $sales = DB::table('transaction_sell_lines as tsl')
                ->join('transactions as t', 't.id', '=', 'tsl.transaction_id')
                ->where('t.business_id', $business_id)
                ->where('t.type', 'sell')
                ->when($start_date && $end_date, function ($q) use ($start_date, $end_date) {
                    return $q->whereBetween('t.transaction_date', [$start_date, $end_date]);
                })
                ->when($location_id, function ($q) use ($location_id) {
                    return $q->where('t.location_id', $location_id);
                })
                ->select('t.location_id', DB::raw('SUM(tsl.quantity * tsl.unit_price_inc_tax) as sales_value'))
                ->groupBy('t.location_id')
                ->get();

            // Get staff usage (internal consumption)
            $staffUsage = DB::table('transaction_sell_lines as tsl')
                ->join('transactions as t', 't.id', '=', 'tsl.transaction_id')
                ->where('t.business_id', $business_id)
                ->where('t.type', 'sell')
                ->where('t.sub_type', 'staff')
                ->when($start_date && $end_date, function ($q) use ($start_date, $end_date) {
                    return $q->whereBetween('t.transaction_date', [$start_date, $end_date]);
                })
                ->when($location_id, function ($q) use ($location_id) {
                    return $q->where('t.location_id', $location_id);
                })
                ->select('t.location_id', DB::raw('SUM(tsl.quantity * tsl.unit_price_inc_tax) as staff_value'))
                ->groupBy('t.location_id')
                ->get();

            $rows = [];
            $stockCategories = [
                'OPENING STOCK' => $openingStock,
                'SALES' => $sales,
                'STAFF USAGE' => $staffUsage,
                'INFLUENCER' => collect(),
                'FREE SALES' => collect(),
            ];

            foreach ($stockCategories as $category => $data) {
                $row = ['category' => $category, 'locations' => [], 'total' => 0];

                foreach ($locations as $loc_id => $loc_name) {
                    $value = 0;
                    if ($category == 'OPENING STOCK') {
                        $value = $data->where('location_id', $loc_id)->first()->opening_value ?? 0;
                    } elseif ($category == 'SALES') {
                        $value = $data->where('location_id', $loc_id)->first()->sales_value ?? 0;
                    } elseif ($category == 'STAFF USAGE') {
                        $value = $data->where('location_id', $loc_id)->first()->staff_value ?? 0;
                    }

                    $row['locations'][$loc_name] = $value;
                    $row['total'] += $value;
                }
                $rows[] = $row;
            }

            // Calculate closing stock
            $closingRow = ['category' => 'CLOSING STOCK', 'locations' => [], 'total' => 0];
            foreach ($locations as $loc_id => $loc_name) {
                $opening = $openingStock->where('location_id', $loc_id)->first()->opening_value ?? 0;
                $sold = $sales->where('location_id', $loc_id)->first()->sales_value ?? 0;
                $staff = $staffUsage->where('location_id', $loc_id)->first()->staff_value ?? 0;
                $closing = $opening - $sold - $staff;

                $closingRow['locations'][$loc_name] = $closing;
                $closingRow['total'] += $closing;
            }
            $rows[] = $closingRow;

            return datatables()->of(collect($rows))
                ->addColumn('locations', function ($row) {
                    return $row['locations'];
                })
                ->addColumn('total', function ($row) {
                    return number_format($row['total'], 2);
                })
                ->editColumn('category', function ($row) {
                    return $row['category'];
                })
                ->make(true);
        }

        return view('report.consolidated_reports.stock-report', compact('locations'));
    }

    public function stockBranchWise(Request $request)
    {
        if (! auth()->user()->can('stock_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');

        $selling_price_groups = SellingPriceGroup::where('business_id', $business_id)
            ->get();
        $allowed_selling_price_group = false;
        foreach ($selling_price_groups as $selling_price_group) {
            if (auth()->user()->can('selling_price_group.' . $selling_price_group->id)) {
                $allowed_selling_price_group = true;
                break;
            }
        }
        if ($this->moduleUtil->isModuleInstalled('Manufacturing') && (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'manufacturing_module'))) {
            $show_manufacturing_data = 1;
        } else {
            $show_manufacturing_data = 0;
        }
        if ($request->ajax()) {
            $filters = request()->only([
                'location_id',
                'category_id',
                'sub_category_id',
                'brand_id',
                'unit_id',
                'tax_id',
                'type',
                'only_mfg_products',
                'active_state',
                'not_for_selling',
                'repair_model_id',
                'product_id',
                'active_state',
            ]);

            $filters['not_for_selling'] = isset($filters['not_for_selling']) && $filters['not_for_selling'] == 'true' ? 1 : 0;

            $filters['show_manufacturing_data'] = $show_manufacturing_data;

            //Return the details in ajax call
            $for = request()->input('for') == 'view_product' ? 'view_product' : 'datatables';

            $products = $this->productUtil->getProductStockDetails($business_id, $filters, $for);
            //To show stock details on view product modal
            if ($for == 'view_product' && ! empty(request()->input('product_id'))) {
                $product_stock_details = $products;

                return view('product.partials.product_stock_details')->with(compact('product_stock_details'));
            }

            $datatable = DataTables::of($products)
                ->editColumn('stock', function ($row) {
                    if ($row->enable_stock) {
                        $stock = $row->stock ? $row->stock : 0;

                        return  '<span class="current_stock" data-orig-value="' . (float) $stock . '" data-unit="' . $row->unit . '"> ' . $this->transactionUtil->num_f($stock, false, null, true) . '</span>' . ' ' . $row->unit;
                    } else {
                        return '--';
                    }
                })
                ->editColumn('product', function ($row) {
                    $name = $row->product;

                    return $name;
                })
                ->addColumn('action', function ($row) {
                    $html = '<a class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline  tw-dw-btn-info tw-w-max " href="' . action([\App\Http\Controllers\ConsolidatedReportController::class, 'productStockHistory'], [$row->product_id]) .
                        '?location_id=' . $row->location_id . '&variation_id=' . $row->variation_id .
                        '"><i class="fas fa-history"></i> ' . __('lang_v1.product_stock_history') . '</a>';

                    // $html = '<button type="button"
                    //             class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline tw-dw-btn-info tw-w-max btn-modal"
                    //             data-container=".view_modal"
                    //             data-href="' . action(
                    //                                 [\App\Http\Controllers\ConsolidatedReportController::class, 'productStockHistory'],
                    //                                 [$row->product_id]
                    //                             ) . '?location_id=' . $row->location_id . '&variation_id=' . $row->variation_id . '">
                    //             <i class="fas fa-history"></i> ' . __('lang_v1.product_stock_history') . '
                    //         </button>';

                    // $html .= ' <button type="button" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline tw-dw-btn-primary tw-w-max view-variants-btn" data-product-id="' . $row->product_id . '" data-location-id="' . $row->location_id . '"><i class="fas fa-eye"></i> View Variants</button>';

                    return $html;
                })
                ->editColumn('total_sold', function ($row) {
                    $total_sold = 0;
                    if ($row->total_sold) {
                        $total_sold = (float) $row->total_sold;
                    }

                    return '<span data-is_quantity="true" class="total_sold" data-orig-value="' . $total_sold . '" data-unit="' . $row->unit . '" >' . $this->transactionUtil->num_f($total_sold, false, null, true) . '</span> ' . $row->unit;
                })
                ->editColumn('total_transfered', function ($row) {
                    $total_transfered = 0;
                    if ($row->total_transfered) {
                        $total_transfered = (float) $row->total_transfered;
                    }

                    return '<span class="total_transfered" data-orig-value="' . $total_transfered . '" data-unit="' . $row->unit . '" >' . $this->transactionUtil->num_f($total_transfered, false, null, true) . '</span> ' . $row->unit;
                })

                ->editColumn('total_adjusted', function ($row) {
                    $total_adjusted = 0;
                    if ($row->total_adjusted) {
                        $total_adjusted = (float) $row->total_adjusted;
                    }

                    return '<span class="total_adjusted" data-orig-value="' . $total_adjusted . '" data-unit="' . $row->unit . '" >' . $this->transactionUtil->num_f($total_adjusted, false, null, true) . '</span> ' . $row->unit;
                })
                ->editColumn('unit_price', function ($row) use ($allowed_selling_price_group) {
                    $html = '';
                    if (auth()->user()->can('access_default_selling_price')) {
                        $html .= $this->transactionUtil->num_f($row->unit_price, true);
                    }

                    if ($allowed_selling_price_group) {
                        $html .= ' <button type="button" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline  tw-dw-btn-primary tw-w-max btn-modal no-print" data-container=".view_modal" data-href="' . action([\App\Http\Controllers\ProductController::class, 'viewGroupPrice'], [$row->product_id]) . '">' . __('lang_v1.view_group_prices') . '</button>';
                    }

                    return $html;
                })
                ->editColumn('stock_price', function ($row) {
                    $html = '<span class="total_stock_price" data-orig-value="'
                        . $row->stock_price . '">' .
                        $this->transactionUtil->num_f($row->stock_price, true) . '</span>';

                    return $html;
                })
                ->editColumn('stock_value_by_sale_price', function ($row) {
                    $stock = $row->stock ? $row->stock : 0;
                    $unit_selling_price = (float) $row->group_price > 0 ? $row->group_price : $row->unit_price;
                    $stock_price = $stock * $unit_selling_price;

                    return  '<span class="stock_value_by_sale_price" data-orig-value="' . (float) $stock_price . '" > ' . $this->transactionUtil->num_f($stock_price, true) . '</span>';
                })
                ->addColumn('potential_profit', function ($row) {
                    $stock = $row->stock ? $row->stock : 0;
                    $unit_selling_price = (float) $row->group_price > 0 ? $row->group_price : $row->unit_price;
                    $stock_price_by_sp = $stock * $unit_selling_price;
                    $potential_profit = (float) $stock_price_by_sp - (float) $row->stock_price;

                    return  '<span class="potential_profit" data-orig-value="' . (float) $potential_profit . '" > ' . $this->transactionUtil->num_f($potential_profit, true) . '</span>';
                })
                ->setRowClass(function ($row) {
                    return $row->enable_stock && $row->stock <= $row->alert_quantity ? 'bg-danger' : '';
                })
                ->removeColumn('enable_stock')
                ->removeColumn('unit')
                ->removeColumn('id');

            $raw_columns = [
                'unit_price',
                'total_transfered',
                'total_sold',
                'total_adjusted',
                'stock',
                'stock_price',
                'stock_value_by_sale_price',
                'potential_profit',
                'action',
            ];

            if ($show_manufacturing_data) {
                $datatable->editColumn('total_mfg_stock', function ($row) {
                    $total_mfg_stock = 0;
                    if ($row->total_mfg_stock) {
                        $total_mfg_stock = (float) $row->total_mfg_stock;
                    }

                    return '<span data-is_quantity="true" class="total_mfg_stock"  data-orig-value="' . $total_mfg_stock . '" data-unit="' . $row->unit . '" >' . $this->transactionUtil->num_f($total_mfg_stock, false, null, true) . '</span> ' . $row->unit;
                });
                $raw_columns[] = 'total_mfg_stock';
            }

            return $datatable->rawColumns($raw_columns)->make(true);
        }

        $categories = Category::forDropdown($business_id, 'product');
        $brands = Brands::forDropdown($business_id);
        $units = Unit::where('business_id', $business_id)
            ->pluck('short_name', 'id');
        $business_locations = BusinessLocation::forDropdown($business_id, true);

        return view('report.consolidated_reports.stock-branch-report')
            ->with(compact('categories', 'brands', 'units', 'business_locations', 'show_manufacturing_data'));
    }

    public function getProductVariants(Request $request)
    {
        if (!auth()->user()->can('stock_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');
        $product_id = $request->get('product_id');
        $location_id = $request->get('location_id');

        if (!$product_id) {
            return response()->json(['error' => 'Product ID is required'], 400);
        }

        $variants = DB::table('product_variations as pv')
            ->join('products as p', 'p.id', '=', 'pv.product_id')
            ->leftJoin('variation_location_details as vld', function ($join) use ($location_id) {
                $join->on('vld.variation_id', '=', 'pv.id');
                if ($location_id) {
                    $join->where('vld.location_id', $location_id);
                }
            })
            ->leftJoin('business_locations as bl', 'bl.id', '=', 'vld.location_id')
            ->leftJoin('variation_value_templates as vvt', 'vvt.id', '=', 'pv.variation_value_id')
            ->where('p.business_id', $business_id)
            ->where('p.id', $product_id)
            ->select([
                'pv.id as variation_id',
                'pv.sub_sku',
                'pv.default_sell_price',
                'vvt.name as variation_name',
                'vld.qty_available',
                'bl.name as location_name',
                'vld.location_id'
            ])
            ->get();

        $grouped_variants = [];
        foreach ($variants as $variant) {
            $key = $variant->variation_id . '_' . ($variant->variation_name ?: 'Default');

            if (!isset($grouped_variants[$key])) {
                $grouped_variants[$key] = [
                    'variation_id' => $variant->variation_id,
                    'sub_sku' => $variant->sub_sku,
                    'variation_name' => $variant->variation_name ?: 'Default',
                    'default_sell_price' => $variant->default_sell_price,
                    'locations' => []
                ];
            }

            if ($variant->location_id) {
                $grouped_variants[$key]['locations'][] = [
                    'location_name' => $variant->location_name,
                    'qty_available' => $variant->qty_available ?: 0
                ];
            }
        }

        return response()->json(['variants' => array_values($grouped_variants)]);
    }

    public function productStockHistory($id)
    {
        if (! auth()->user()->can('stock_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');

        if (request()->ajax()) {

            //for ajax call $id is variation id else it is product id
            $stock_details = $this->productUtil->getVariationStockDetails($business_id, $id, request()->input('location_id'));
            $stock_history = $this->productUtil->getVariationStockHistory($business_id, $id, request()->input('location_id'));

            //if mismach found update stock in variation location details
            if (isset($stock_history[0]) && (float) $stock_details['current_stock'] != (float) $stock_history[0]['stock']) {
                VariationLocationDetails::where(
                    'variation_id',
                    $id
                )
                    ->where('location_id', request()->input('location_id'))
                    ->update(['qty_available' => $stock_history[0]['stock']]);
                $stock_details['current_stock'] = $stock_history[0]['stock'];
            }

            return view('report.consolidated_reports.partials.stock_history_details')
                ->with(compact('stock_details', 'stock_history'));
        }

        $product = Product::where('business_id', $business_id)
            ->with(['variations', 'variations.product_variation'])
            ->findOrFail($id);

        //Get all business locations
        $business_locations = BusinessLocation::forDropdown($business_id);

        return view('product.stock_history')
            ->with(compact('product', 'business_locations'));
    }
}
