import { useMemo, useState, type FormEvent } from 'react'
import { Navigate, useSearchParams } from 'react-router-dom'
import { ApiError } from '../api/client'
import { useAuth } from '../auth/AuthContext'

const errorMessages: Record<string, string> = {
  oauth_not_configured: 'Google or OpenID is not configured yet. Use a demo account or add credentials to .env.',
  oauth_failed: 'The identity provider could not complete sign-in.',
  account_inactive: 'This account is inactive.',
}

export function LoginPage() {
  const { user, login } = useAuth()
  const [params] = useSearchParams()
  const [email, setEmail] = useState('alice@example.com')
  const [password, setPassword] = useState('password')
  const [error, setError] = useState<string | null>(null)
  const [submitting, setSubmitting] = useState(false)

  const oauthError = useMemo(() => {
    const code = params.get('error')
    return code ? errorMessages[code] ?? 'Sign-in failed.' : null
  }, [params])

  if (user) {
    return <Navigate to="/" replace />
  }

  async function onSubmit(event: FormEvent) {
    event.preventDefault()
    setSubmitting(true)
    setError(null)
    try {
      await login(email, password)
    } catch (err) {
      setError(err instanceof ApiError ? err.message : 'Unable to sign in.')
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <div className="login-page">
      <form className="card login-card" onSubmit={(event) => void onSubmit(event)}>
        <p className="eyebrow">Attendance Management</p>
        <h1>Sign in</h1>
        <p className="muted">Use a demo account, Google, or your OpenID provider.</p>
        {(error || oauthError) && <div className="alert">{error || oauthError}</div>}
        <label>
          Email
          <input value={email} onChange={(event) => setEmail(event.target.value)} type="email" required />
        </label>
        <label>
          Password
          <input
            value={password}
            onChange={(event) => setPassword(event.target.value)}
            type="password"
            required
          />
        </label>
        <button type="submit" disabled={submitting}>
          {submitting ? 'Signing in…' : 'Sign in'}
        </button>
        <div className="oauth-row">
          <a className="button secondary" href="/auth/google/redirect">
            Continue with Google
          </a>
          <a className="button secondary" href="/auth/oidc/redirect">
            Continue with OpenID
          </a>
        </div>
        <p className="hint">
          Demo: admin@example.com, manager@example.com, alice@example.com — password <code>password</code>
        </p>
      </form>
    </div>
  )
}
