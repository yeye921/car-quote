# 신차 견적 비교

고객이 차량과 옵션을 골라 견적을 요청하면 딜러들이 할인·할부 조건을 제출하고, 고객이 받은 견적을 **월 납입금 순으로 비교**하는 미니 프로젝트입니다.

채용 지원을 준비하며 Laravel + React(Vite)를 익히려고 Claude Code로 제작했습니다 (2026.12, 1인).

실서비스가 아닌 학습용이고, 배포하지 않았습니다. 범위는 견적 요청 → 견적 제출 → 비교까지입니다.

## 화면

**고객: 견적 요청과 받은 견적 비교**

![고객 화면](docs/screenshots/customer.png)

| 딜러: 견적 제출 | 관리자: 전체 목록 | 로그인 |
| --- | --- | --- |
| ![딜러 화면](docs/screenshots/dealer.png) | ![관리자 화면](docs/screenshots/admin.png) | ![로그인 화면](docs/screenshots/login.png) |

## 기능 범위

| 역할 | 되는 것 |
| --- | --- |
| 고객 | 차량·옵션을 골라 견적 요청 등록, 받은 견적을 월 납입금 낮은 순으로 비교. 자기 요청만 보임 |
| 딜러 | 들어온 요청 목록 조회, 요청당 한 번 견적 제출(차량가 할인, 할부 개월, 연 금리). 자기 견적만 보임 |
| 관리자 | 전체 요청과 견적 조회 (화면 하나) |

만들지 않은 것: 회원 가입, 결제, 소셜 로그인, 알림, 견적 수정·삭제, 페이지네이션.

## 구조

Laravel 13 (API 전용, PHP 8.5) · Sanctum · PostgreSQL 17 · React 19 + Vite + TypeScript · Docker Compose

```
api/                       Laravel API
  routes/api.php           라우트 8개
  app/Http/Controllers     Auth, Car, QuoteRequest, Quote
  app/Http/Requests        FormRequest (입력 검증)
  app/Policies             QuoteRequestPolicy, QuotePolicy
  app/Services             MonthlyPayment (월 납입금 계산)
  tests/Feature            QuoteTest
frontend/src/              React 화면 (역할별 페이지 3개 + 로그인)
```

**테이블** (금액은 모두 원 단위 정수)

```
users ──< quote_requests >── cars ──< car_options
              │    └──< car_option_quote_request >──┘
              └──< quotes >── users(딜러)
```

| 테이블 | 주요 컬럼 |
| --- | --- |
| `users` | name, email, password, role (`customer` / `dealer` / `admin`) |
| `cars`, `car_options` | 차량(base_price)과 차량별 옵션(price) |
| `quote_requests` | customer_id, car_id, total_price (요청 시점에 서버가 합산한 차량가 + 옵션가) |
| `car_option_quote_request` | 요청에서 고른 옵션 (다대다) |
| `quotes` | quote_request_id, dealer_id, discount, months, interest_rate, final_price, monthly_payment. `(quote_request_id, dealer_id)` 유니크 |

**월 납입금은 서버에서 계산합니다.** 클라이언트는 할인·개월·금리만 보내고, 금액을 보내도 무시합니다. [MonthlyPayment](api/app/Services/MonthlyPayment.php)가 원리금균등상환 공식으로 계산해 `quotes.monthly_payment`에 저장합니다.

```
월 납입금 = P × r × (1+r)^n ÷ ((1+r)^n − 1)
P = 차량가 − 할인, r = 연 금리 ÷ 12, n = 할부 개월 (무이자는 P ÷ n)
예: 원금 2,700만 원, 36개월, 연 6% → 월 821,392원
```

**권한은 Policy와 쿼리 스코프로 처리합니다.**

- 역할 확인: Policy의 `create`를 FormRequest의 `authorize()`에서 호출합니다 (고객만 요청 등록, 딜러만 견적 제출).
- 남의 요청 차단: `QuoteRequestPolicy::view`가 소유자를 확인하고, 아니면 403을 돌려줍니다.
- 목록 범위: 모델의 `visibleTo` 스코프가 쿼리에서 걸러 냅니다. 고객은 자기 요청만, 딜러는 요청 안의 자기 견적만 받습니다.
- 중복 제출: FormRequest에서 422로 막습니다. 동시 요청으로 검사를 둘 다 통과하면 DB 유니크 제약이 막고, 이때도 422로 응답합니다.

입력 검증은 모두 FormRequest에 있습니다. 옵션이 고른 차량의 것인지, 할인이 차량가보다 작은지도 여기서 확인합니다.

## 테스트

Feature 테스트 6개, 2026-12-28 실행 결과 **6개 통과 (26 assertions)**.

```sh
docker compose exec api php artisan test
```

| 테스트 | 확인하는 것 |
| --- | --- |
| 월 납입금을 서버에서 계산한다 | 원리금균등 계산 값, 무이자 계산 값, 클라이언트가 보낸 금액 무시 |
| 고객은 남의 견적 요청을 조회할 수 없다 | 상세 403, 목록에서 제외 |
| 딜러는 같은 요청에 견적을 두 번 제출할 수 없다 | 두 번째 제출 422, DB에 1건만 존재 |
| 동시에 들어온 중복 제출도 422로 막는다 | 검증 통과 후 저장 직전에 같은 견적이 먼저 저장된 경우에도 500이 아닌 422 |
| 딜러에게는 자기 견적만 보인다 | 다른 딜러의 견적은 응답에 없음 |
| 고객은 견적을 제출할 수 없고 딜러는 요청을 등록할 수 없다 | 역할별 403 |

테스트는 PostgreSQL이 아니라 메모리 SQLite에서 돕니다. 프론트 테스트는 없습니다.

## 실행 방법

Docker만 있으면 됩니다. 처음 뜰 때 `.env` 생성, 마이그레이션, 시드를 자동으로 실행합니다.

```sh
docker compose up --build
```

- 화면: http://localhost:5173
- API: http://localhost:8000/api

| 역할 | 시드 계정 (비밀번호는 모두 `password`) |
| --- | --- |
| 고객 | customer1@example.com, customer2@example.com |
| 딜러 | dealer1@example.com, dealer2@example.com |
| 관리자 | admin@example.com |

차량 5종과 옵션이 함께 들어갑니다. 가격은 예시용 임의 값입니다.

## 한계

- 학습용입니다. 배포, 운영 환경 설정, 로그·모니터링은 다루지 않았고 `php artisan serve` 개발 서버로 실행합니다.
- Sanctum 토큰을 브라우저 `localStorage`에 저장합니다. 실서비스라면 쿠키 기반 SPA 인증을 검토해야 합니다.
- 목록 API에 페이지네이션이 없고, 견적을 수정하거나 취소할 수 없습니다.
- 할부 개월은 12·24·36·48·60, 금리는 0~20%로 고정했습니다. 선수금, 리스·렌트는 다루지 않습니다.
