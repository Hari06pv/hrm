import { useMemo, useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { api } from '../api/client'
import type { Holiday, LeaveRequest } from '../types'

function isoDate(value: Date) {
  const month = String(value.getMonth() + 1).padStart(2, '0')
  const day = String(value.getDate()).padStart(2, '0')
  return `${value.getFullYear()}-${month}-${day}`
}

function monthRange(anchor: Date) {
  const start = new Date(anchor.getFullYear(), anchor.getMonth(), 1)
  const end = new Date(anchor.getFullYear(), anchor.getMonth() + 1, 0)
  return {
    start: isoDate(start),
    end: isoDate(end),
    startDate: start,
    days: end.getDate(),
  }
}

export function CalendarPage() {
  const [anchor, setAnchor] = useState(() => new Date())
  const range = useMemo(() => monthRange(anchor), [anchor])
  const calendarQuery = useQuery({
    queryKey: ['calendar', range.start, range.end],
    queryFn: () =>
      api<{ data: LeaveRequest[]; holidays: Holiday[] }>(`/api/calendar?start=${range.start}&end=${range.end}`),
  })

  const firstWeekday = range.startDate.getDay()
  const cells = Array.from({ length: firstWeekday + range.days }, (_, index) => {
    if (index < firstWeekday) {
      return null
    }
    return index - firstWeekday + 1
  })

  return (
    <section>
      <header className="page-header">
        <div>
          <p className="eyebrow">Schedule</p>
          <h1>Leave calendar</h1>
        </div>
        <div className="row">
          <button type="button" className="secondary" onClick={() => setAnchor(new Date(anchor.getFullYear(), anchor.getMonth() - 1, 1))}>
            Previous
          </button>
          <strong>
            {anchor.toLocaleString(undefined, { month: 'long', year: 'numeric' })}
          </strong>
          <button type="button" className="secondary" onClick={() => setAnchor(new Date(anchor.getFullYear(), anchor.getMonth() + 1, 1))}>
            Next
          </button>
        </div>
      </header>
      <article className="card">
        <div className="calendar-grid labels">
          {['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].map((day) => (
            <span key={day}>{day}</span>
          ))}
        </div>
        <div className="calendar-grid">
          {cells.map((day, index) => {
            if (!day) {
              return <div key={`empty-${index}`} className="calendar-cell empty" />
            }
            const date = `${anchor.getFullYear()}-${String(anchor.getMonth() + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`
            const leaves = (calendarQuery.data?.data ?? []).filter(
              (leave) => leave.start_date <= date && leave.end_date >= date,
            )
            const holiday = (calendarQuery.data?.holidays ?? []).find((item) => item.holiday_date.slice(0, 10) === date)
            return (
              <div key={date} className="calendar-cell">
                <strong>{day}</strong>
                {holiday && <span className="pill holiday">{holiday.name}</span>}
                {leaves.map((leave) => (
                  <span key={leave.id} className="pill approved">
                    {leave.user_name}
                  </span>
                ))}
              </div>
            )
          })}
        </div>
      </article>
    </section>
  )
}
