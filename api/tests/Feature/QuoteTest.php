<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Car;
use App\Models\Quote;
use App\Models\QuoteRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class QuoteTest extends TestCase
{
    use RefreshDatabase;

    private function user(Role $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    /** 차량가 3,000만 원짜리 견적 요청을 만든다 */
    private function quoteRequestOf(User $customer): QuoteRequest
    {
        $car = Car::create(['brand' => '현대', 'name' => '테스트카', 'base_price' => 30_000_000]);

        return QuoteRequest::create([
            'customer_id' => $customer->id,
            'car_id' => $car->id,
            'total_price' => 30_000_000,
        ]);
    }

    public function test_월_납입금을_서버에서_계산한다(): void
    {
        $quoteRequest = $this->quoteRequestOf($this->user(Role::Customer));

        // 3,000만 원에서 300만 원 할인 → 원금 2,700만 원, 36개월, 연 6%
        // 월 금리 0.5% 기준 원리금균등 월 납입금 = 821,392원
        Sanctum::actingAs($this->user(Role::Dealer));
        $this->postJson("/api/quote-requests/{$quoteRequest->id}/quotes", [
            'discount' => 3_000_000,
            'months' => 36,
            'interest_rate' => 6,
            'monthly_payment' => 1, // 클라이언트가 보낸 값은 무시되어야 한다
        ])
            ->assertCreated()
            ->assertJson(['final_price' => 27_000_000, 'monthly_payment' => 821_392]);

        // 무이자면 원금 ÷ 개월 수: 3,000만 원 ÷ 60 = 50만 원
        Sanctum::actingAs($this->user(Role::Dealer));
        $this->postJson("/api/quote-requests/{$quoteRequest->id}/quotes", [
            'discount' => 0,
            'months' => 60,
            'interest_rate' => 0,
        ])
            ->assertCreated()
            ->assertJson(['monthly_payment' => 500_000]);
    }

    public function test_고객은_남의_견적_요청을_조회할_수_없다(): void
    {
        $owner = $this->user(Role::Customer);
        $quoteRequest = $this->quoteRequestOf($owner);

        // 다른 고객: 상세는 403, 목록에는 안 보인다
        Sanctum::actingAs($this->user(Role::Customer));
        $this->getJson("/api/quote-requests/{$quoteRequest->id}")->assertForbidden();
        $this->getJson('/api/quote-requests')->assertOk()->assertJsonCount(0);

        // 본인은 볼 수 있다
        Sanctum::actingAs($owner);
        $this->getJson("/api/quote-requests/{$quoteRequest->id}")->assertOk();
        $this->getJson('/api/quote-requests')->assertOk()->assertJsonCount(1);
    }

    public function test_딜러는_같은_요청에_견적을_두_번_제출할_수_없다(): void
    {
        $quoteRequest = $this->quoteRequestOf($this->user(Role::Customer));
        $payload = ['discount' => 1_000_000, 'months' => 24, 'interest_rate' => 5.5];

        Sanctum::actingAs($this->user(Role::Dealer));
        $this->postJson("/api/quote-requests/{$quoteRequest->id}/quotes", $payload)->assertCreated();
        $this->postJson("/api/quote-requests/{$quoteRequest->id}/quotes", $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quote');

        $this->assertDatabaseCount('quotes', 1);
    }

    public function test_동시에_들어온_중복_제출도_422로_막는다(): void
    {
        $quoteRequest = $this->quoteRequestOf($this->user(Role::Customer));
        $dealer = $this->user(Role::Dealer);

        // 동시 요청 재현: 검증(중복 없음)을 통과한 뒤 저장하기 직전에,
        // 같은 딜러의 다른 요청이 먼저 저장된 상황을 만든다.
        $otherRequestSaved = false;
        Quote::creating(function () use (&$otherRequestSaved, $quoteRequest, $dealer) {
            if ($otherRequestSaved) {
                return;
            }
            $otherRequestSaved = true;

            DB::table('quotes')->insert([
                'quote_request_id' => $quoteRequest->id,
                'dealer_id' => $dealer->id,
                'discount' => 0,
                'months' => 12,
                'interest_rate' => 3,
                'final_price' => 30_000_000,
                'monthly_payment' => 2_540_811,
            ]);
        });

        Sanctum::actingAs($dealer);
        $this->postJson("/api/quote-requests/{$quoteRequest->id}/quotes", [
            'discount' => 1_000_000, 'months' => 24, 'interest_rate' => 5.5,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quote');

        $this->assertDatabaseCount('quotes', 1);
    }

    public function test_딜러에게는_자기_견적만_보인다(): void
    {
        $quoteRequest = $this->quoteRequestOf($this->user(Role::Customer));
        $payload = ['discount' => 0, 'months' => 12, 'interest_rate' => 3];

        $otherDealer = $this->user(Role::Dealer);
        Sanctum::actingAs($otherDealer);
        $this->postJson("/api/quote-requests/{$quoteRequest->id}/quotes", $payload)->assertCreated();

        $me = $this->user(Role::Dealer);
        Sanctum::actingAs($me);
        $this->postJson("/api/quote-requests/{$quoteRequest->id}/quotes", $payload)->assertCreated();

        // 요청에는 견적이 2개 있지만 내 것 하나만 내려온다
        $this->getJson('/api/quote-requests')
            ->assertOk()
            ->assertJsonCount(1, '0.quotes')
            ->assertJsonPath('0.quotes.0.dealer_id', $me->id);
    }

    public function test_고객은_견적을_제출할_수_없고_딜러는_요청을_등록할_수_없다(): void
    {
        $customer = $this->user(Role::Customer);
        $quoteRequest = $this->quoteRequestOf($customer);

        Sanctum::actingAs($customer);
        $this->postJson("/api/quote-requests/{$quoteRequest->id}/quotes", [
            'discount' => 0, 'months' => 12, 'interest_rate' => 3,
        ])->assertForbidden();

        Sanctum::actingAs($this->user(Role::Dealer));
        $this->postJson('/api/quote-requests', ['car_id' => $quoteRequest->car_id])->assertForbidden();
    }
}
