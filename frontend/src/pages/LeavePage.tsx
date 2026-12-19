import { useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api, ApiError } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import type { LeaveRequest, LeaveType } from '../types'

export function LeavePage() {
  const { user } = useAuth()
  const queryClient = useQueryClient()
  const [error, setError] = useState<string | null>(null)
  const [leaveTypeId, setLeaveTypeId] = useState('')
  const [startDate, setStartDate] = useState('')
  const [endDate, setEndDate] = useState('')
  const [reason, setReason] = useState('')

  const typesQuery = useQuery({
    queryKey: ['leave-types'],
    queryFn: () => api<{ data: LeaveType[] }>('/api/leave-types'),
  })
  const leavesQuery = useQuery({
    queryKey: ['leaves'],
    queryFn: () => api<{ data: LeaveRequest[] }>('/api/leaves'),
  })

  const applyMutation = useMutation({
    mutationFn: () =>
      api('/api/leaves', {
        method: 'POST',
        body: JSON.stringify({
          leave_type_id: Number(leaveTypeId),
          start_date: startDate,
          end_date: endDate,
          reason,
        }),
      }),
    onSuccess: async () => {
      setError(null)
      setReason('')
      await queryClient.invalidateQueries({ queryKey: ['leaves'] })
    },
    onError: (err) => setError(err instanceof ApiError ? err.message : 'Unable to apply for leave'),
  })

  const reviewMutation = useMutation({
    mutationFn: ({ id, action }: { id: number; action: 'approve' | 'reject' }) =>
      api(`/api/leaves/${id}/${action}`, { method: 'POST', body: JSON.stringify({}) }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: ['leaves'] })
      await queryClient.invalidateQueries({ queryKey: ['calendar'] })
      await queryClient.invalidateQueries({ queryKey: ['dashboard-absentees'] })
    },
  })

  function onSubmit(event: FormEvent) {
    event.preventDefault()
    applyMutation.mutate()
  }

  const canReview = user?.role === 'manager' || user?.role === 'admin'

  return (
    <section>
      <header className="page-header">
        <div>
          <p className="eyebrow">Time off</p>
          <h1>Leave requests</h1>
        </div>
      </header>
      <div className="grid two">
        <form className="card" onSubmit={onSubmit}>
          <h2>Apply for leave</h2>
          {error && <div className="alert">{error}</div>}
          <label>
            Type
            <select value={leaveTypeId} onChange={(event) => setLeaveTypeId(event.target.value)} required>
              <option value="">Select type</option>
              {(typesQuery.data?.data ?? []).map((type) => (
                <option key={type.id} value={type.id}>
                  {type.name}
                </option>
              ))}
            </select>
          </label>
          <label>
            Start
            <input type="date" value={startDate} onChange={(event) => setStartDate(event.target.value)} required />
          </label>
          <label>
            End
            <input type="date" value={endDate} onChange={(event) => setEndDate(event.target.value)} required />
          </label>
          <label>
            Reason
            <textarea value={reason} onChange={(event) => setReason(event.target.value)} rows={3} />
          </label>
          <button type="submit" disabled={applyMutation.isPending}>
            Submit request
          </button>
        </form>
        <article className="card">
          <h2>{canReview ? 'Leave listing and approvals' : 'Your leave listing'}</h2>
          <table>
            <thead>
              <tr>
                <th>Who</th>
                <th>Dates</th>
                <th>Status</th>
                {canReview && <th></th>}
              </tr>
            </thead>
            <tbody>
              {(leavesQuery.data?.data ?? []).map((leave) => (
                <tr key={leave.id}>
                  <td>
                    <strong>{leave.user_name}</strong>
                    <div className="muted">{leave.leave_type}</div>
                  </td>
                  <td>
                    {leave.start_date} → {leave.end_date}
                  </td>
                  <td>
                    <span className={`pill ${leave.status}`}>{leave.status}</span>
                  </td>
                  {canReview && (
                    <td>
                      {leave.status === 'pending' && leave.user_id !== user?.id && (
                        <div className="row">
                          <button type="button" onClick={() => reviewMutation.mutate({ id: leave.id, action: 'approve' })}>
                            Approve
                          </button>
                          <button
                            type="button"
                            className="secondary"
                            onClick={() => reviewMutation.mutate({ id: leave.id, action: 'reject' })}
                          >
                            Reject
                          </button>
                        </div>
                      )}
                    </td>
                  )}
                </tr>
              ))}
            </tbody>
          </table>
        </article>
      </div>
    </section>
  )
}
