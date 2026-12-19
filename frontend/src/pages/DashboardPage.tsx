import { useQuery } from '@tanstack/react-query'
import { Bar, BarChart, CartesianGrid, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts'
import { api } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import type { AbsenteeSummary, DashboardUser } from '../types'

export function DashboardPage() {
  const { user } = useAuth()
  const usersQuery = useQuery({
    queryKey: ['dashboard-users'],
    queryFn: () => api<{ data: DashboardUser[] }>('/api/dashboard/users'),
  })
  const absenteesQuery = useQuery({
    queryKey: ['dashboard-absentees'],
    queryFn: () => api<AbsenteeSummary>('/api/dashboard/absentees'),
  })

  const chartData = absenteesQuery.data
    ? [
        { name: 'Present', value: absenteesQuery.data.totals.present },
        { name: 'On leave', value: absenteesQuery.data.totals.on_leave },
        { name: 'Absent', value: absenteesQuery.data.totals.absent },
      ]
    : []

  return (
    <section>
      <header className="page-header">
        <div>
          <p className="eyebrow">Today</p>
          <h1>{user?.role === 'employee' ? 'Your status' : 'Team dashboard'}</h1>
        </div>
      </header>
      <div className="grid two">
        <article className="card">
          <h2>Today’s absentees</h2>
          <div className="chart-wrap">
            <ResponsiveContainer width="100%" height={260}>
              <BarChart data={chartData}>
                <CartesianGrid strokeDasharray="3 3" />
                <XAxis dataKey="name" />
                <YAxis allowDecimals={false} />
                <Tooltip />
                <Bar dataKey="value" fill="#1f6f5b" radius={[8, 8, 0, 0]} />
              </BarChart>
            </ResponsiveContainer>
          </div>
        </article>
        <article className="card">
          <h2>Users</h2>
          <table>
            <thead>
              <tr>
                <th>Name</th>
                <th>Role</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              {(usersQuery.data?.data ?? []).map((row) => (
                <tr key={row.id}>
                  <td>
                    <strong>{row.name}</strong>
                    <div className="muted">{row.email}</div>
                  </td>
                  <td>{row.role}</td>
                  <td>
                    <span className={`pill ${row.status}`}>{row.status.replace('_', ' ')}</span>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </article>
      </div>
    </section>
  )
}
