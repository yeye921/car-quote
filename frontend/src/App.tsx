import { useEffect, useState } from 'react'
import type { FormEvent } from 'react'
import { api, tokenStore } from './api'
import type { Role, User } from './api'
import AdminPage from './AdminPage'
import CustomerPage from './CustomerPage'
import DealerPage from './DealerPage'

const ROLE_LABEL: Record<Role, string> = { customer: '고객', dealer: '딜러', admin: '관리자' }

// 로그인 여부와 역할에 따라 화면 하나를 보여 준다 (라우터 없이 단순하게)
export default function App() {
  const [user, setUser] = useState<User | null>(null)
  const [loading, setLoading] = useState(tokenStore.get() !== null)

  // 새로고침해도 저장된 토큰으로 로그인 상태를 복원한다
  useEffect(() => {
    if (!tokenStore.get()) return
    api<User>('/me')
      .then(setUser)
      .catch(() => tokenStore.clear())
      .finally(() => setLoading(false))
  }, [])

  async function logout() {
    await api('/logout', 'POST').catch(() => {})
    tokenStore.clear()
    setUser(null)
  }

  if (loading) return <p className="container">불러오는 중…</p>
  if (!user) return <LoginPage onLogin={setUser} />

  return (
    <>
      <header className="topbar">
        <div className="container row between">
          <div className="logo">신차 견적 비교</div>
          <div className="row">
            <span className={user.role === 'customer' ? 'badge soft' : 'badge'}>{ROLE_LABEL[user.role]}</span>
            <strong>{user.name}</strong>
            <button className="btn-ghost" onClick={logout}>
              로그아웃
            </button>
          </div>
        </div>
      </header>
      {user.role === 'customer' && <CustomerPage />}
      {user.role === 'dealer' && <DealerPage />}
      {user.role === 'admin' && <AdminPage />}
    </>
  )
}

// 시드 계정. 버튼을 누르면 이메일 칸을 채워 준다.
const DEMO_ACCOUNTS: { label: string; email: string }[] = [
  { label: '고객', email: 'customer1@example.com' },
  { label: '딜러', email: 'dealer1@example.com' },
  { label: '관리자', email: 'admin@example.com' },
]

function LoginPage({ onLogin }: { onLogin: (user: User) => void }) {
  const [email, setEmail] = useState(DEMO_ACCOUNTS[0].email)
  const [password, setPassword] = useState('password')
  const [error, setError] = useState('')

  async function submit(event: FormEvent) {
    event.preventDefault()
    setError('')
    try {
      const result = await api<{ token: string; user: User }>('/login', 'POST', { email, password })
      tokenStore.set(result.token)
      onLogin(result.user)
    } catch (e) {
      setError((e as Error).message)
    }
  }

  return (
    <div className="login">
      <section className="login-intro">
        <div className="logo">신차 견적 비교</div>
        <div>
          <h1 className="headline">
            한 번의 요청으로
            <br />
            딜러 견적을
            <br />
            <em>월 납입금 비교.</em>
          </h1>
          <p className="lead">
            차량과 옵션을 고르면 딜러들이 할인과 할부 조건을 보내요. 받은 견적은 월 납입금이 낮은 순서로 정리돼요.
          </p>
        </div>
      </section>

      <section className="login-form">
        <form className="form" onSubmit={submit}>
          <h2 className="title">로그인</h2>
          <label className="field">
            <span className="label">이메일</span>
            <input className="input on-white" type="email" value={email} onChange={(e) => setEmail(e.target.value)} />
          </label>
          <label className="field">
            <span className="label">비밀번호</span>
            <input
              className="input on-white"
              type="password"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
            />
          </label>
          <button className="btn">로그인</button>
          {error && <p className="error">{error}</p>}

          <div className="panel">
            <div className="label">체험 계정으로 바로 채우기</div>
            <div className="segments" style={{ margin: '14px 0' }}>
              {DEMO_ACCOUNTS.map((account) => (
                <button
                  key={account.email}
                  type="button"
                  aria-pressed={email === account.email}
                  onClick={() => {
                    setEmail(account.email)
                    setPassword('password')
                  }}
                >
                  {account.label}
                </button>
              ))}
            </div>
            <div className="sub">비밀번호는 모두 password 입니다.</div>
          </div>
        </form>
      </section>
    </div>
  )
}
