<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Utils\TransactionUtil;
use App\Utils\BusinessUtil;
use App\Transaction;
use App\TransactionSellLine;
use Illuminate\Support\Facades\DB;

class SalesReportController extends Controller
{

    public function index(Request $request)
    {
        // Step 1: Base query to get all transactions (without using with())
        $salesQuery = Transaction::leftJoin('contacts', 'transactions.contact_id', '=', 'contacts.id')
            ->leftJoin('transactions as SR', 'transactions.id', '=', 'SR.return_parent_id')
            ->leftJoin('business_locations as bl', 'transactions.location_id', '=', 'bl.id')
            ->leftJoin('transaction_payments as tp', 'transactions.id', '=', 'tp.transaction_id')
            ->where('transactions.type', 'sell');

        if ($request->filled('business_id')) {
            $salesQuery->where('transactions.business_id', $request->get('business_id'));
        }
        if ($request->filled('location_id')) {
            $salesQuery->where('transactions.location_id', $request->get('location_id'));
        }
        if ($request->filled('from_date') && $request->filled('to_date')) {
            $from = date('Y-m-d', strtotime($request->get('from_date')));
            $to = date('Y-m-d', strtotime($request->get('to_date')));
            $salesQuery->whereDate('transactions.transaction_date', '>=', $from)
                ->whereDate('transactions.transaction_date', '<=', $to);
        }

        // Step 2: Get the base transaction data
        $transactions = $salesQuery
            ->groupBy('transactions.id')
            ->select([
                'transactions.id',
                'transactions.invoice_no as invoice_no',
                'transactions.transaction_date',
                DB::raw('"Sales" as receipt_type'),
                'transactions.total_before_tax as net_amount',
                'transactions.final_total as invoice_amount',
                DB::raw('(transactions.total_before_tax * (transactions.discount_amount / 100)) as discount_amount'),
                'SR.final_total as return_amount',
                'SR.tax_amount as return_tax_amount',
                'tp.method as payment_method',
            ])
            ->get();

        // Step 3: Get all sell lines
        $transactionIds = $transactions->pluck('id');
        $sellLines = TransactionSellLine::leftJoin('tax_rates', 'transaction_sell_lines.tax_id', '=', 'tax_rates.id')
            ->whereIn('transaction_sell_lines.transaction_id', $transactionIds)
            ->select([
                'transaction_sell_lines.transaction_id',
                'transaction_sell_lines.unit_price_before_discount as unit_price',
                'transaction_sell_lines.unit_price_inc_tax as unit_sale_price',
                'transaction_sell_lines.line_discount_type as discount_type',
                'transaction_sell_lines.line_discount_amount as discount_amount',
                'transaction_sell_lines.item_tax',
                'transaction_sell_lines.quantity',
                DB::raw('CAST(transaction_sell_lines.item_tax * transaction_sell_lines.quantity AS DECIMAL(10,2)) as tax_amount'),
                'tax_rates.name as tax'
            ])
            ->get()
            ->groupBy('transaction_id');

        // Step 4: Attach sell lines and total tax to each transaction
        $results = $transactions->map(function ($transaction) use ($sellLines) {
            $lines = $sellLines->get($transaction->id, collect());

            $transaction->total_tax = number_format($lines->sum('tax_amount'), 2, '.', '');

            $transaction->items = $lines;

            return $transaction;
        });


        return response()->json([
            'status' => 'success',
            'data' => $results
        ]);
    }
}
