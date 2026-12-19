import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import type { User } from '../types'

export function ProfilePage() {
  const { refresh } = useAuth()
  const queryClient = useQueryClient()
  const profileQuery = useQuery({
    queryKey: ['profile'],
    queryFn: async () => {
      const payload = await api<{ data: User }>('/api/identities')
      return payload.data
    },
  })

  const unlinkMutation = useMutation({
    mutationFn: (provider: string) => api(`/api/identities/${provider}`, { method: 'DELETE' }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: ['profile'] })
      await refresh()
    },
  })

  const identities = profileQuery.data?.identities ?? []
  const linked = (provider: string) => identities.some((identity) => identity.provider === provider)

  return (
    <section>
      <header className="page-header">
        <div>
          <p className="eyebrow">Account</p>
          <h1>Linked sign-in methods</h1>
        </div>
      </header>
      <article className="card">
        <p>
          Signed in as <strong>{profileQuery.data?.name}</strong> ({profileQuery.data?.email})
        </p>
        <div className="link-list">
          {(['google', 'oidc'] as const).map((provider) => (
            <div key={provider} className="link-row">
              <div>
                <strong>{provider === 'google' ? 'Google' : 'OpenID Connect'}</strong>
                <div className="muted">{linked(provider) ? 'Linked' : 'Not linked'}</div>
              </div>
              {linked(provider) ? (
                <button type="button" className="secondary" onClick={() => unlinkMutation.mutate(provider)}>
                  Unlink
                </button>
              ) : (
                <a className="button" href={provider === 'google' ? '/auth/google/redirect' : '/auth/oidc/redirect'}>
                  Link
                </a>
              )}
            </div>
          ))}
        </div>
      </article>
    </section>
  )
}
