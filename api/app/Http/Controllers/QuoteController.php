<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreQuoteRequest;
use App\Models\QuoteRequest;
use App\Services\MonthlyPayment;

class QuoteController extends Controller
{
    /** 딜러가 견적을 제출한다. 최종 차량가와 월 납입금은 서버가 계산한다. */
    public function store(StoreQuoteRequest $request, QuoteRequest $quoteRequest)
    {
        $data = $request->validated();
        $finalPrice = $quoteRequest->total_price - $data['discount'];

        $quote = $quoteRequest->quotes()->create([
            'dealer_id' => $request->user()->id,
            'discount' => $data['discount'],
            'months' => $data['months'],
            'interest_rate' => $data['interest_rate'],
            'final_price' => $finalPrice,
            'monthly_payment' => MonthlyPayment::calculate($finalPrice, $data['months'], $data['interest_rate']),
        ]);

        return response()->json($quote, 201);
    }
}
