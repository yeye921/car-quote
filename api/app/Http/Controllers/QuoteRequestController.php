<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreQuoteRequestRequest;
use App\Models\Car;
use App\Models\CarOption;
use App\Models\QuoteRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class QuoteRequestController extends Controller
{
    /** 목록: 고객은 자기 요청만, 딜러·관리자는 전체 (세 역할의 화면이 모두 이 API 하나를 쓴다) */
    public function index(Request $request)
    {
        $user = $request->user();

        return QuoteRequest::visibleTo($user)
            ->with($this->relationsFor($user))
            ->latest('id')
            ->get();
    }

    /** 고객이 차량과 옵션을 골라 견적 요청을 등록한다 */
    public function store(StoreQuoteRequestRequest $request)
    {
        $optionIds = $request->validated('option_ids', []);

        // 가격은 클라이언트가 보낸 값을 믿지 않고 서버에서 다시 합산한다
        $totalPrice = Car::findOrFail($request->validated('car_id'))->base_price
            + CarOption::whereIn('id', $optionIds)->sum('price');

        $quoteRequest = DB::transaction(function () use ($request, $optionIds, $totalPrice) {
            $quoteRequest = QuoteRequest::create([
                'customer_id' => $request->user()->id,
                'car_id' => $request->validated('car_id'),
                'total_price' => $totalPrice,
            ]);
            $quoteRequest->options()->attach($optionIds);

            return $quoteRequest;
        });

        return response()->json($quoteRequest->load($this->relationsFor($request->user())), 201);
    }

    /** 상세: 남의 요청이면 Policy가 403으로 막는다 */
    public function show(Request $request, QuoteRequest $quoteRequest)
    {
        Gate::authorize('view', $quoteRequest);

        return $quoteRequest->load($this->relationsFor($request->user()));
    }

    /**
     * 응답에 함께 실을 관계.
     * 견적은 월 납입금이 낮은 순으로 정렬하고, 딜러에게는 자기 견적만 싣는다.
     */
    private function relationsFor(User $user): array
    {
        return [
            'car',
            'options',
            'customer:id,name',
            'quotes' => fn ($query) => $query
                ->visibleTo($user)
                ->with('dealer:id,name')
                ->orderBy('monthly_payment'),
        ];
    }
}
