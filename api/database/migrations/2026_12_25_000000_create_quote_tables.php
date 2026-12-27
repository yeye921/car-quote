<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 견적 도메인 테이블 5개. 금액은 모두 원 단위 정수로 저장한다.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cars', function (Blueprint $table) {
            $table->id();
            $table->string('brand');
            $table->string('name');
            $table->unsignedBigInteger('base_price');
            $table->timestamps();
        });

        Schema::create('car_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedBigInteger('price');
            $table->timestamps();
        });

        // 고객이 등록하는 견적 요청
        Schema::create('quote_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('car_id')->constrained();
            $table->unsignedBigInteger('total_price'); // 요청 시점의 차량가 + 옵션가
            $table->timestamps();
        });

        // 견적 요청에서 고른 옵션 (다대다)
        Schema::create('car_option_quote_request', function (Blueprint $table) {
            $table->foreignId('quote_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('car_option_id')->constrained();
            $table->primary(['quote_request_id', 'car_option_id']);
        });

        // 딜러가 제출하는 견적
        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dealer_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('discount');
            $table->unsignedSmallInteger('months');
            $table->decimal('interest_rate', 5, 2); // 연 금리(%)
            $table->unsignedBigInteger('final_price'); // total_price - discount
            $table->unsignedBigInteger('monthly_payment'); // 서버에서 계산
            $table->timestamps();

            // 딜러는 한 요청에 견적을 한 번만 낼 수 있다 (DB 차원의 마지막 방어선)
            $table->unique(['quote_request_id', 'dealer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotes');
        Schema::dropIfExists('car_option_quote_request');
        Schema::dropIfExists('quote_requests');
        Schema::dropIfExists('car_options');
        Schema::dropIfExists('cars');
    }
};
