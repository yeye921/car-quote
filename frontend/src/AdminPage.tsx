import { useEffect, useState } from 'react'
import { api, won } from './api'
import type { QuoteRequest } from './api'
import RequestHead from './RequestHead'

// 관리자 화면: 전체 요청과 그에 달린 견적을 한 화면에서 본다
export default function AdminPage() {
  const [requests, setRequests] = useState<QuoteRequest[]>([])

  useEffect(() => {
    api<QuoteRequest[]>('/quote-requests').then(setRequests)
  }, [])

  const quoteCount = requests.reduce((sum, request) => sum + request.quotes.length, 0)
  const waitingCount = requests.filter((request) => request.quotes.length === 0).length

  return (
    <>
      <div className="white">
        <section className="container hero">
          <div>
            <p className="eyebrow">관리자</p>
            <h1 className="headline">전체 요청·견적</h1>
          </div>
          <div className="row">
            <div className="stat">
              <span className="label">견적 요청</span>
              <strong>{requests.length}건</strong>
            </div>
            <div className="stat">
              <span className="label">제출된 견적</span>
              <strong>{quoteCount}건</strong>
            </div>
            <div className="stat soft">
              <span className="label blue">견적 없는 요청</span>
              <strong>{waitingCount}건</strong>
            </div>
          </div>
        </section>
      </div>

      <section className="container section stack">
        {requests.length === 0 && <div className="card muted">아직 등록된 요청이 없어요.</div>}

        {requests.map((request) => (
          <article key={request.id} className="card">
            <RequestHead request={request} />

            {request.quotes.length === 0 ? (
              <div className="panel muted">아직 제출된 견적이 없어요.</div>
            ) : (
              <div className="table-box">
                <table>
                  <thead>
                    <tr>
                      <th>딜러</th>
                      <th>할인</th>
                      <th>최종 차량가</th>
                      <th>할부</th>
                      <th>연 금리</th>
                      <th>월 납입금</th>
                    </tr>
                  </thead>
                  <tbody>
                    {/* 서버가 월 납입금 낮은 순으로 정렬해서 내려 준다 */}
                    {request.quotes.map((quote, index) => (
                      <tr key={quote.id}>
                        <td>
                          {quote.dealer?.name} {index === 0 && <span className="badge soft">최저</span>}
                        </td>
                        <td>{won(quote.discount)}</td>
                        <td>{won(quote.final_price)}</td>
                        <td>{quote.months}개월</td>
                        <td>{quote.interest_rate}%</td>
                        <td>
                          <strong>{won(quote.monthly_payment)}</strong>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </article>
        ))}
      </section>
    </>
  )
}
