# 신차 견적 비교 (미니 프로젝트)

고객이 차량과 옵션을 골라 견적을 요청하면, 딜러들이 할인·할부 조건을 제출하고,
고객은 받은 견적을 **월 납입금이 낮은 순**으로 비교하는 작은 서비스입니다.

> 지원을 준비하며 Claude Code로 제작했습니다.

## 기술

| 구분 | 사용 기술 |
| --- | --- |
| 백엔드 | Laravel 13 (API 전용), PHP 8.5, Sanctum 토큰 인증 |
| DB | PostgreSQL 17 |
| 프론트 | React 19 + Vite + TypeScript |
| 실행 | Docker Compose (`api`, `frontend`, `db`) |

## 실행 방법

Docker만 있으면 됩니다.

```sh
docker compose up --build
```

- 화면: http://localhost:5173
- API: http://localhost:8000/api

`api` 컨테이너가 처음 뜰 때 `.env.example`을 복사해 `.env`를 만들고, 마이그레이션과 시드를 자동으로 실행합니다
([api/docker-entrypoint.sh](api/docker-entrypoint.sh)). `.env`는 커밋하지 않습니다.

코드를 고친 뒤에는 `docker compose up --build`로 다시 띄웁니다.
DB까지 처음 상태로 되돌리려면 `docker compose down -v` 후 다시 실행합니다.

### 시드 계정 (비밀번호는 모두 `password`)

| 역할 | 이메일 |
| --- | --- |
| 고객 | customer1@example.com, customer2@example.com |
| 딜러 | dealer1@example.com, dealer2@example.com |
| 관리자 | admin@example.com |

차량 5종(아반떼, 쏘나타, K5, 쏘렌토, G80)과 옵션이 함께 들어갑니다. 가격은 예시용 임의 값입니다.

### 테스트

```sh
docker compose exec api php artisan test
```

테스트는 메모리 SQLite에서 돌기 때문에 실행 중인 DB의 데이터를 건드리지 않습니다.

| 테스트 | 확인하는 것 |
| --- | --- |
| 월 납입금을 서버에서 계산한다 | 원리금균등 계산 값, 무이자 계산 값, 클라이언트가 보낸 금액 무시 |
| 고객은 남의 견적 요청을 조회할 수 없다 | 상세 403, 목록에서 제외 |
| 딜러는 같은 요청에 견적을 두 번 제출할 수 없다 | 두 번째 제출 422 |
| 딜러에게는 자기 견적만 보인다 | 다른 딜러의 견적은 응답에 없음 |
| 고객은 견적을 제출할 수 없고 딜러는 요청을 등록할 수 없다 | 역할별 403 |

## 기능

| 역할 | 할 수 있는 일 |
| --- | --- |
| 고객 | 차량·옵션을 골라 견적 요청 등록, 받은 견적을 월 납입금 순으로 비교 (자기 요청만 보임) |
| 딜러 | 들어온 견적 요청 목록 조회, 요청당 한 번 견적 제출 (자기 견적만 보임) |
| 관리자 | 전체 요청·견적 목록 조회 |

## 테이블 구조

금액은 모두 원 단위 정수입니다.

```
users ──< quote_requests >── cars ──< car_options
              │    └──< car_option_quote_request >──┘
              └──< quotes >── users(딜러)
```

| 테이블 | 주요 컬럼 | 설명 |
| --- | --- | --- |
| `users` | name, email, password, **role** | role은 `customer` / `dealer` / `admin` |
| `cars` | brand, name, base_price | 차량 |
| `car_options` | car_id, name, price | 차량별 옵션 |
| `quote_requests` | customer_id, car_id, total_price | 고객의 견적 요청. total_price = 차량가 + 고른 옵션가 (요청 시점에 서버가 합산) |
| `car_option_quote_request` | quote_request_id, car_option_id | 요청에서 고른 옵션 (다대다) |
| `quotes` | quote_request_id, dealer_id, discount, months, interest_rate, final_price, monthly_payment | 딜러의 견적. `(quote_request_id, dealer_id)` 유니크 |

이 밖에 Laravel 기본 테이블(`personal_access_tokens`, `cache`, `jobs`, `sessions` 등)이 있습니다.

## API

`/api/login`을 뺀 모든 API는 `Authorization: Bearer {토큰}` 헤더가 필요합니다.

| 메서드 | 경로 | 설명 | 권한 |
| --- | --- | --- | --- |
| POST | `/api/login` | 로그인, 토큰 발급 | 누구나 |
| GET | `/api/me` | 내 정보 | 로그인 |
| POST | `/api/logout` | 현재 토큰 폐기 | 로그인 |
| GET | `/api/cars` | 차량·옵션 목록 | 로그인 |
| GET | `/api/quote-requests` | 견적 요청 목록 (견적 포함) | 고객은 자기 것만, 딜러·관리자는 전체 |
| POST | `/api/quote-requests` | 견적 요청 등록 | 고객 |
| GET | `/api/quote-requests/{id}` | 견적 요청 상세 | 고객은 자기 것만 |
| POST | `/api/quote-requests/{id}/quotes` | 견적 제출 | 딜러, 요청당 1회 |

## 월 납입금 계산

서버의 [MonthlyPayment](api/app/Services/MonthlyPayment.php)가 원리금균등상환 방식으로 계산합니다.
클라이언트는 할인·개월·금리만 보내고, 금액은 보내도 무시됩니다.

```
할부 원금 P = 차량가(옵션 포함) − 할인
월 금리   r = 연 금리 ÷ 12
월 납입금   = P × r × (1+r)^n ÷ ((1+r)^n − 1)     (n = 할부 개월)
무이자(0%)  = P ÷ n
```

예: 원금 2,700만 원, 36개월, 연 6% → 월 821,392원

## 코드 읽는 순서

백엔드 (`api/`)

1. [routes/api.php](api/routes/api.php) — 전체 API 한눈에
2. [database/migrations/2026_12_25_000000_create_quote_tables.php](api/database/migrations/2026_12_25_000000_create_quote_tables.php) — 테이블
3. [app/Models](api/app/Models) — 관계와 조회 범위(`visibleTo`)
4. [app/Policies](api/app/Policies) — 누가 무엇을 할 수 있는지
5. [app/Http/Requests](api/app/Http/Requests) — 입력 검증, 중복 제출 차단
6. [app/Http/Controllers](api/app/Http/Controllers) — 실제 처리
7. [app/Services/MonthlyPayment.php](api/app/Services/MonthlyPayment.php) — 월 납입금 계산
8. [tests/Feature/QuoteTest.php](api/tests/Feature/QuoteTest.php) — 테스트

프론트 (`frontend/src/`)

1. [api.ts](frontend/src/api.ts) — 타입과 fetch 래퍼
2. [App.tsx](frontend/src/App.tsx) — 로그인, 역할별 화면 분기
3. [CustomerPage.tsx](frontend/src/CustomerPage.tsx), [DealerPage.tsx](frontend/src/DealerPage.tsx), [AdminPage.tsx](frontend/src/AdminPage.tsx)
4. [RequestHead.tsx](frontend/src/RequestHead.tsx) — 세 화면이 같이 쓰는 요청 카드 머리 부분
5. [index.css](frontend/src/index.css) — 화면 스타일 전체 (라이브러리 없이 CSS 파일 하나)

## 권한을 지키는 방법

- **역할 확인**: Policy의 `create`가 역할을 확인하고, FormRequest의 `authorize()`가 이를 호출합니다.
- **남의 요청 차단**: `QuoteRequestPolicy::view`가 고객의 소유 여부를 확인합니다 (아니면 403).
- **목록 범위**: 모델의 `visibleTo` 스코프가 쿼리 단계에서 걸러 냅니다. 고객은 자기 요청만, 딜러는 요청 안의 자기 견적만 받습니다.
- **중복 제출**: FormRequest에서 422로 막고, DB 유니크 제약이 한 번 더 막습니다.

## 일부러 넣지 않은 것

결제, 소셜 로그인, 알림, 회원 가입, 견적 수정·삭제, 페이지네이션.
