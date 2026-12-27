import { useEffect, useState } from 'react'
import type { FormEvent } from 'react'
import { api, won } from './api'
import type { Car, QuoteRequest } from './api'
import RequestHead from './RequestHead'

// 고객 화면: 견적 요청 등록 + 내 요청별로 받은 견적 비교
export default function CustomerPage() {
  const [cars, setCars] = useState<Car[]>([])
  const [requests, setRequests] = useState<QuoteRequest[]>([])
  const [carId, setCarId] = useState<number | null>(null)
  const [optionIds, setOptionIds] = useState<number[]>([])
  const [error, setError] = useState('')

  const loadRequests = () => api<QuoteRequest[]>('/quote-requests').then(setRequests)

  useEffect(() => {
    api<Car[]>('/cars').then((list) => {
      setCars(list)
      setCarId(list[0]?.id ?? null)
    })
    loadRequests()
  }, [])

  const car = cars.find((c) => c.id === carId)

  // 화면에 미리 보여 주는 합계. 실제 저장되는 금액은 서버가 다시 계산한다.
  const optionTotal = (car?.options ?? [])
    .filter((option) => optionIds.includes(option.id))
    .reduce((sum, option) => sum + option.price, 0)

  function toggleOption(id: number) {
    setOptionIds((ids) => (ids.includes(id) ? ids.filter((x) => x !== id) : [...ids, id]))
  }

  async function submit(event: FormEvent) {
    event.preventDefault()
    setError('')
    try {
      await api('/quote-requests', 'POST', { car_id: carId, option_ids: optionIds })
      setOptionIds([])
      await loadRequests()
    } catch (e) {
      setError((e as Error).message)
    }
  }

  return (
    <>
      <div className="white">
        <section className="container hero top">
          <div style={{ flex: '1 1 380px' }}>
            <p className="eyebrow">간편한 견적 신청</p>
            <h1 className="headline">
              차량만 고르면
              <br />
              딜러 견적이
              <br />
              <em>한곳에.</em>
            </h1>
            <p className="lead">
              차량과 옵션을 고르고 요청을 등록하세요. 딜러들이 보낸 견적을 월 납입금이 낮은 순서로 정리해 드려요.
            </p>
          </div>

          <form className="form panel" style={{ flex: '1 1 520px', padding: 32 }} onSubmit={submit}>
            <div className="field">
              <span className="label">차량</span>
              <div className="tiles">
                {cars.map((c) => (
                  <button
                    key={c.id}
                    type="button"
                    className="tile"
                    aria-pressed={c.id === carId}
                    onClick={() => {
                      setCarId(c.id)
                      setOptionIds([]) // 차량을 바꾸면 옵션 선택을 비운다
                    }}
                  >
                    <span className="sub">{c.brand}</span>
                    <strong>{c.name}</strong>
                    <span className="muted">{won(c.base_price)}</span>
                  </button>
                ))}
              </div>
            </div>

            <div className="field">
              <span className="label">옵션</span>
              <div className="row">
                {car?.options.map((option) => (
                  <label key={option.id} className="pill">
                    <input
                      type="checkbox"
                      checked={optionIds.includes(option.id)}
                      onChange={() => toggleOption(option.id)}
                    />
                    {option.name} +{won(option.price)}
                  </label>
                ))}
              </div>
            </div>

            {car && (
              <div className="panel white row between">
                <span className="muted">
                  차량가 {won(car.base_price)} + 옵션 {won(optionTotal)}
                </span>
                <span className="price">{won(car.base_price + optionTotal)}</span>
              </div>
            )}

            <button className="btn" disabled={!car}>
              견적 요청 등록
            </button>
            {error && <p className="error">{error}</p>}
          </form>
        </section>
      </div>

      <section className="container section stack">
        <div className="row between">
          <h2 className="headline" style={{ fontSize: 40 }}>
            내 견적함
          </h2>
          <p className="muted">월 납입금이 낮은 순서로 보여 드려요.</p>
        </div>

        {requests.length === 0 && <div className="card muted">아직 등록한 요청이 없어요.</div>}

        {requests.map((request) => {
          // 서버가 월 납입금 낮은 순으로 정렬해서 내려 주므로 첫 번째가 최저다
          const lowest = request.quotes[0]?.monthly_payment ?? 0

          return (
            <article key={request.id} className="card">
              <RequestHead request={request} />

              {request.quotes.length === 0 && (
                <div className="panel muted">
                  아직 받은 견적이 없어요. 딜러가 견적을 보내면 여기에 월 납입금 순으로 모아 드릴게요.
                </div>
              )}

              {request.quotes.map((quote, index) => {
                const isFirst = index === 0

                return (
                  <div key={quote.id} className={isFirst ? 'panel soft row' : 'panel outline row'}>
                    <div className={isFirst ? 'rank first' : 'rank'}>{index + 1}</div>
                    <div>
                      <div className="row">
                        <strong style={{ fontSize: 19 }}>딜러 {quote.dealer?.name}</strong>
                        {isFirst && <span className="badge blue-fill">최저 월 납입금</span>}
                      </div>
                      <div className="muted" style={{ marginTop: 8 }}>
                        할인 {won(quote.discount)} · 최종 차량가 {won(quote.final_price)} · {quote.months}개월 · 연{' '}
                        {quote.interest_rate}%
                      </div>
                    </div>
                    <div className="right">
                      <div className={isFirst ? 'sub blue' : 'sub'}>
                        월 납입금{!isFirst && ` · 1위보다 +${won(quote.monthly_payment - lowest)}`}
                      </div>
                      <div className="price big">{won(quote.monthly_payment)}</div>
                    </div>
                  </div>
                )
              })}
            </article>
          )
        })}
      </section>
    </>
  )
}
