import { useEffect, useState } from 'react'
import type { FormEvent } from 'react'
import { api, won } from './api'
import type { QuoteRequest } from './api'
import RequestHead from './RequestHead'

// 딜러 화면: 들어온 견적 요청 목록. 요청마다 견적을 한 번 제출할 수 있다.
export default function DealerPage() {
  const [requests, setRequests] = useState<QuoteRequest[]>([])

  const load = () => api<QuoteRequest[]>('/quote-requests').then(setRequests)

  useEffect(() => {
    load()
  }, [])

  // 서버는 딜러에게 자기 견적만 내려 주므로, 견적이 있으면 내가 이미 제출한 요청이다
  const submittedCount = requests.filter((request) => request.quotes.length > 0).length

  return (
    <>
      <div className="white">
        <section className="container hero">
          <div>
            <p className="eyebrow">들어온 견적 요청</p>
            <h1 className="headline">
              조건만 넣으세요.
              <br />
              월 납입금은 <em>자동 계산.</em>
            </h1>
          </div>
          <div className="row">
            <div className="stat soft">
              <span className="label blue">견적 대기</span>
              <strong>{requests.length - submittedCount}건</strong>
            </div>
            <div className="stat">
              <span className="label">제출 완료</span>
              <strong>{submittedCount}건</strong>
            </div>
          </div>
        </section>
      </div>

      <section className="container section stack">
        {requests.length === 0 && <div className="card muted">아직 들어온 요청이 없어요.</div>}

        {requests.map((request) => {
          const myQuote = request.quotes[0]

          return (
            <article key={request.id} className="card">
              <RequestHead
                request={request}
                badge={
                  myQuote ? (
                    <span className="badge gray">제출 완료</span>
                  ) : (
                    <span className="badge blue-fill">견적 대기</span>
                  )
                }
              />

              {myQuote ? (
                <div className="panel soft row">
                  <div>
                    <div className="sub blue">내가 보낸 견적</div>
                    <div style={{ fontSize: 17, fontWeight: 600, marginTop: 8 }}>
                      할인 {won(myQuote.discount)} · 최종 차량가 {won(myQuote.final_price)} · {myQuote.months}개월 · 연{' '}
                      {myQuote.interest_rate}%
                    </div>
                  </div>
                  <div className="right">
                    <div className="sub blue">월 납입금</div>
                    <div className="price big">{won(myQuote.monthly_payment)}</div>
                  </div>
                </div>
              ) : (
                <QuoteForm requestId={request.id} onSubmitted={load} />
              )}
            </article>
          )
        })}
      </section>
    </>
  )
}

const MONTH_CHOICES = [12, 24, 36, 48, 60]

function QuoteForm({ requestId, onSubmitted }: { requestId: number; onSubmitted: () => void }) {
  const [discount, setDiscount] = useState('0')
  const [months, setMonths] = useState(36)
  const [interestRate, setInterestRate] = useState('5.5')
  const [error, setError] = useState('')

  async function submit(event: FormEvent) {
    event.preventDefault()
    setError('')
    try {
      await api(`/quote-requests/${requestId}/quotes`, 'POST', {
        discount: Number(discount),
        months,
        interest_rate: Number(interestRate),
      })
      onSubmitted()
    } catch (e) {
      setError((e as Error).message)
    }
  }

  return (
    <form className="form panel" onSubmit={submit}>
      <div className="row" style={{ alignItems: 'flex-end' }}>
        <label className="field">
          <span className="label">차량가 할인 (원)</span>
          <input
            className="input"
            type="number"
            min="0"
            step="10000"
            value={discount}
            onChange={(e) => setDiscount(e.target.value)}
          />
        </label>
        <label className="field">
          <span className="label">연 금리 (%)</span>
          <input
            className="input"
            type="number"
            min="0"
            max="20"
            step="0.1"
            value={interestRate}
            onChange={(e) => setInterestRate(e.target.value)}
          />
        </label>
        <div className="field" style={{ flexGrow: 2, flexBasis: 320 }}>
          <span className="label">할부 개월</span>
          <div className="segments">
            {MONTH_CHOICES.map((choice) => (
              <button key={choice} type="button" aria-pressed={choice === months} onClick={() => setMonths(choice)}>
                {choice}
              </button>
            ))}
          </div>
        </div>
      </div>

      <div className="row between">
        <p className="muted">
          최종 차량가와 월 납입금은 제출하면 서버가 계산해요. 한 요청에는 한 번만 제출할 수 있어요.
        </p>
        <button className="btn">견적 제출</button>
      </div>
      {error && <p className="error">{error}</p>}
    </form>
  )
}
