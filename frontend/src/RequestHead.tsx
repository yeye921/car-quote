import type { ReactNode } from 'react'
import { won } from './api'
import type { QuoteRequest } from './api'

// 견적 요청 카드의 머리 부분. 고객·딜러·관리자 화면이 같이 쓴다.
export default function RequestHead({ request, badge }: { request: QuoteRequest; badge?: ReactNode }) {
  return (
    <div className="row between">
      <div>
        <div className="row">
          {badge}
          <span className="sub">
            요청 #{request.id} · 고객 {request.customer.name}
          </span>
        </div>
        <h3 className="title">
          {request.car.brand} {request.car.name}
        </h3>
        <div className="row" style={{ marginTop: 10 }}>
          {request.options.length === 0 && <span className="chip">옵션 없음</span>}
          {request.options.map((option) => (
            <span key={option.id} className="chip">
              {option.name}
            </span>
          ))}
        </div>
      </div>
      <div className="right">
        <div className="sub">차량가</div>
        <div className="price">{won(request.total_price)}</div>
      </div>
    </div>
  )
}
