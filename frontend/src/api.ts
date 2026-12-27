// 서버 응답 타입과 fetch 래퍼

export type Role = 'customer' | 'dealer' | 'admin'

export type User = { id: number; name: string; email: string; role: Role }

export type CarOption = { id: number; name: string; price: number }

export type Car = { id: number; brand: string; name: string; base_price: number; options: CarOption[] }

export type Quote = {
  id: number
  dealer_id: number
  dealer?: { id: number; name: string }
  discount: number
  months: number
  interest_rate: number
  final_price: number
  monthly_payment: number
}

export type QuoteRequest = {
  id: number
  total_price: number
  car: Car
  options: CarOption[]
  customer: { id: number; name: string }
  quotes: Quote[]
}

const API_URL = import.meta.env.VITE_API_URL ?? 'http://localhost:8000/api'

export const tokenStore = {
  get: () => localStorage.getItem('token'),
  set: (token: string) => localStorage.setItem('token', token),
  clear: () => localStorage.removeItem('token'),
}

/** JSON 요청을 보내고, 실패하면 서버가 준 메시지로 Error를 던진다 */
export async function api<T>(path: string, method = 'GET', body?: unknown): Promise<T> {
  const token = tokenStore.get()

  const response = await fetch(API_URL + path, {
    method,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
    },
    body: body === undefined ? undefined : JSON.stringify(body),
  })

  if (response.status === 204) return undefined as T

  const data = await response.json()
  if (!response.ok) throw new Error(data.message ?? '요청에 실패했습니다.')

  return data as T
}

export const won = (amount: number) => amount.toLocaleString('ko-KR') + '원'
