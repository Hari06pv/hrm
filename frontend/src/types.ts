export type Role = 'employee' | 'manager' | 'admin'

export type User = {
  id: number
  name: string
  email: string
  role: Role
  team_id: number | null
  team: string | null
  manager_id: number | null
  manager: string | null
  is_active: boolean
  identities?: { provider: string; email: string | null }[]
}

export type AttendanceRecord = {
  id: number
  work_date: string
  clock_in_at: string | null
  clock_out_at: string | null
}

export type LeaveType = {
  id: number
  name: string
  slug: string
  annual_allowance: number
}

export type LeaveRequest = {
  id: number
  user_id: number
  user_name: string | null
  leave_type: string | null
  leave_type_id: number
  start_date: string
  end_date: string
  status: 'pending' | 'approved' | 'rejected'
  reason: string | null
  review_note: string | null
  reviewed_by: string | null
  reviewed_at: string | null
}

export type DashboardUser = {
  id: number
  name: string
  email: string
  role: Role
  team: string | null
  manager: string | null
  status: 'present' | 'on_leave' | 'absent'
  clock_in_at: string | null
  clock_out_at: string | null
}

export type AbsenteeSummary = {
  date: string
  totals: {
    present: number
    on_leave: number
    absent: number
  }
  people: DashboardUser[]
}

export type Holiday = {
  id: number
  name: string
  holiday_date: string
}
