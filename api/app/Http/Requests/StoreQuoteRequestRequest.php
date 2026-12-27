<?php

namespace App\Http\Requests;

use App\Models\QuoteRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// 고객의 "견적 요청 등록" 입력 검증
class StoreQuoteRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', QuoteRequest::class);
    }

    public function rules(): array
    {
        return [
            'car_id' => ['required', 'integer', 'exists:cars,id'],
            'option_ids' => ['array'],
            // 옵션은 반드시 고른 차량의 옵션이어야 한다
            'option_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('car_options', 'id')->where('car_id', $this->input('car_id')),
            ],
        ];
    }
}
