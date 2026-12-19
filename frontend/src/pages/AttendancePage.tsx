import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api, ApiError } from '../api/client'
import type { AttendanceRecord } from '../types'
import { useState } from 'react'

export function AttendancePage() {
  const queryClient = useQueryClient()
  const [error, setError] = useState<string | null>(null)
  const todayQuery = useQuery({
    queryKey: ['attendance-today'],
    queryFn: async () => {
      const payload = await api<{ data: AttendanceRecord | null }>('/api/attendance/today')
      return payload.data
    },
  })
  const historyQuery = useQuery({
    queryKey: ['attendance-history'],
    queryFn: () => api<{ data: AttendanceRecord[] }>('/api/attendance/history'),
  })

  const clockIn = useMutation({
    mutationFn: () => api('/api/attendance/clock-in', { method: 'POST' }),
    onSuccess: async () => {
      setError(null)
      await queryClient.invalidateQueries({ queryKey: ['attendance-today'] })
      await queryClient.invalidateQueries({ queryKey: ['attendance-history'] })
      await queryClient.invalidateQueries({ queryKey: ['dashboard-users'] })
      await queryClient.invalidateQueries({ queryKey: ['dashboard-absentees'] })
    },
    onError: (err) => setError(err instanceof ApiError ? err.message : 'Clock-in failed'),
  })

  const clockOut = useMutation({
    mutationFn: () => api('/api/attendance/clock-out', { method: 'POST' }),
    onSuccess: async () => {
      setError(null)
      await queryClient.invalidateQueries({ queryKey: ['attendance-today'] })
      await queryClient.invalidateQueries({ queryKey: ['attendance-history'] })
    },
    onError: (err) => setError(err instanceof ApiError ? err.message : 'Clock-out failed'),
  })

  const today = todayQuery.data

  return (
    <section>
      <header className="page-header">
        <div>
          <p className="eyebrow">Presence</p>
          <h1>Clock in and out</h1>
        </div>
      </header>
      <article className="card clock-card">
        {error && <div className="alert">{error}</div>}
        <p>
          Today:{' '}
          {today?.clock_in_at
            ? `In at ${new Date(today.clock_in_at).toLocaleTimeString()}`
            : 'Not clocked in'}
          {today?.clock_out_at ? ` · Out at ${new Date(today.clock_out_at).toLocaleTimeString()}` : ''}
        </p>
        <div className="row">
          <button type="button" onClick={() => clockIn.mutate()} disabled={clockIn.isPending}>
            Clock in
          </button>
          <button type="button" className="secondary" onClick={() => clockOut.mutate()} disabled={clockOut.isPending}>
            Clock out
          </button>
        </div>
      </article>
      <article className="card">
        <h2>Recent history</h2>
        <table>
          <thead>
            <tr>
              <th>Date</th>
              <th>In</th>
              <th>Out</th>
            </tr>
          </thead>
          <tbody>
            {(historyQuery.data?.data ?? []).map((row) => (
              <tr key={row.id}>
                <td>{row.work_date}</td>
                <td>{row.clock_in_at ? new Date(row.clock_in_at).toLocaleTimeString() : '—'}</td>
                <td>{row.clock_out_at ? new Date(row.clock_out_at).toLocaleTimeString() : '—'}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </article>
    </section>
  )
}
