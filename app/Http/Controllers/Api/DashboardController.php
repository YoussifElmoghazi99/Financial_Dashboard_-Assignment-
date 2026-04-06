<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function summary(Request $request){
        
        //assign user id
        $userId = $request->user()->id;

        //get the data that will show in Dashboard

        // total income
        $totalIncome = DB::table('financial_records')
        ->where('user_id' , $userId)
        ->where('type' , 'income')
        ->sum('amount');

        // total expense
        $totalExpense = DB::table('financial_records')
        ->where('user_id',$userId)
        ->where('type' , 'expense')
        ->sum('amount');

        // get leatest 5 transactions
        $recentTransactions = DB::table('financial_records')
        ->where('user_id' , $userId)
        ->orderBy('date','desc')
        ->limit(5)
        ->get();

        // get sum amount of category
        $categoryBreakdown = DB::table('financial_records')
        ->where('user_id' ,$userId)
        ->select('category' , DB::raw('SUM(amount) as total'))
        ->groupBy('category')
        ->get();

        return response()->json([
            'total_income'           => $totalIncome , 
            'total_expense'          => $totalExpense,
            'net_balance'            => $totalIncome - $totalExpense,
            'recent_transactions'    => $recentTransactions,
            'category_breakdown'     => $categoryBreakdown
        ]);

        
    }
}
