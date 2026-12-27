<?php

namespace App\Http\Requests;

use App\Models\Quote;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

// 딜러의 "견적 제출" 입력 검증
class StoreQuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Quote::class);
    }

    public function rules(): array
    {
        // 라우트 {quoteRequest}로 바인딩된 견적 요청
        $quoteRequest = $this->route('quoteRequest');

        return [
            // 할인은 차량가보다 작아야 한다 (할부 원금이 0 이하가 되지 않게)
            'discount' => ['required', 'integer', 'min:0', 'max:'.($quoteRequest->total_price - 1)],
            'months' => ['required', 'integer', Rule::in([12, 24, 36, 48, 60])],
            'interest_rate' => ['required', 'numeric', 'min:0', 'max:20'],
        ];
    }

    /** 같은 딜러가 같은 요청에 두 번 제출하면 422로 막는다 */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $alreadySubmitted = $this->route('quoteRequest')->quotes()
                    ->where('dealer_id', $this->user()->id)
                    ->exists();

                if ($alreadySubmitted) {
                    $validator->errors()->add('quote', '이미 이 요청에 견적을 제출했습니다.');
                }
            },
        ];
    }
}
