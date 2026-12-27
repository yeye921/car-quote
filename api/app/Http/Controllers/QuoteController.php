<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreQuoteRequest;
use App\Models\QuoteRequest;
use App\Services\MonthlyPayment;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class QuoteController extends Controller
{
    /** 딜러가 견적을 제출한다. 최종 차량가와 월 납입금은 서버가 계산한다. */
    public function store(StoreQuoteRequest $request, QuoteRequest $quoteRequest)
    {
        $data = $request->validated();
        $finalPrice = $quoteRequest->total_price - $data['discount'];

        try {
            $quote = $quoteRequest->quotes()->create([
                'dealer_id' => $request->user()->id,
                'discount' => $data['discount'],
                'months' => $data['months'],
                'interest_rate' => $data['interest_rate'],
                'final_price' => $finalPrice,
                'monthly_payment' => MonthlyPayment::calculate($finalPrice, $data['months'], $data['interest_rate']),
            ]);
        } catch (UniqueConstraintViolationException) {
            // 같은 딜러의 요청이 동시에 들어와 FormRequest의 중복 검사를 둘 다 통과한 경우.
            // DB 유니크 제약이 막아 주므로, 500 대신 같은 422 응답으로 바꿔 돌려준다.
            throw ValidationException::withMessages(['quote' => '이미 이 요청에 견적을 제출했습니다.']);
        }

        return response()->json($quote, 201);
    }
}
