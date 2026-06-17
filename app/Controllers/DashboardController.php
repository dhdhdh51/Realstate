<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Models\Lead;
use App\Models\Employee;
use App\Models\Booking;
use App\Models\Attendance;
use App\Models\Target;
use App\Models\Task;
use App\Models\Property;

class DashboardController extends Controller
{
    public function index(): void
    {
        $role = Auth::roleSlug();
        $employee = Auth::employee();
        $db = Database::instance();

        $stats = [];
        $data = ['pageTitle' => 'Dashboard', 'active' => 'dashboard', 'role' => $role, 'employee' => $employee];

        if (in_array($role, ['super_admin', 'admin', 'hr'], true)) {
            $stats = [
                ['Total Employees', Employee::count(), 'bi-people', '/employees'],
                ['Active Leads', Lead::query()->whereRaw("status NOT IN ('Won','Lost')")->count(), 'bi-person-lines-fill', '/leads'],
                ['Properties', Property::count(), 'bi-buildings', '/properties'],
                ['Bookings (MTD)', Booking::query()->whereRaw('booking_date >= ?', [date('Y-m-01')])->count(), 'bi-journal-check', '/bookings'],
            ];
            $data['pipeline'] = Lead::pipelineCounts();
            $data['present_today'] = Attendance::query()->where('work_date', today())->whereIn('status', ['Present', 'Late', 'Field Attendance', 'Overtime'])->count();
            $data['on_leave_today'] = Attendance::query()->where('work_date', today())->where('status', 'Leave')->count();
            $data['revenue_mtd'] = (float) $db->selectOne("SELECT COALESCE(SUM(total_amount),0) s FROM bookings WHERE booking_date >= ?", [date('Y-m-01')])['s'];
            $data['collection_mtd'] = (float) $db->selectOne("SELECT COALESCE(SUM(amount),0) s FROM payments WHERE payment_date >= ?", [date('Y-m-01')])['s'];
            $data['top_performers'] = $db->select(
                "SELECT e.full_name, COALESCE(SUM(t.achieved_value),0) achieved, COALESCE(SUM(t.target_value),0) target
                 FROM targets t INNER JOIN employees e ON e.id = t.employee_id
                 WHERE t.category = 'Revenue' AND t.status = 'Active'
                 GROUP BY e.id, e.full_name ORDER BY achieved DESC LIMIT 5"
            );
            $data['recent_leads'] = Lead::withAgent([]);
            $data['recent_leads'] = array_slice($data['recent_leads'], 0, 6);
        } elseif ($role === 'manager') {
            $deptId = $employee ? (int) $employee['department_id'] : 0;
            $teamIds = array_column(Employee::inDepartment($deptId), 'id');
            $stats = [
                ['My Team', count($teamIds), 'bi-people', '/employees'],
                ['Team Leads', Lead::query()->whereIn('assigned_to', $teamIds ?: [0])->whereRaw("status NOT IN ('Won','Lost')")->count(), 'bi-person-lines-fill', '/leads'],
                ['Team Bookings (MTD)', Booking::query()->whereIn('agent_id', $teamIds ?: [0])->whereRaw('booking_date >= ?', [date('Y-m-01')])->count(), 'bi-journal-check', '/bookings'],
                ['Open Targets', Target::query()->where('department_id', $deptId)->where('status', 'Active')->count(), 'bi-bullseye', '/targets'],
            ];
            $data['team_targets'] = Target::withDetails(['department_id' => $deptId, 'status' => 'Active']);
            $data['present_today'] = Attendance::query()->where('work_date', today())->whereIn('employee_id', $teamIds ?: [0])->whereIn('status', ['Present', 'Late', 'Field Attendance'])->count();
        } else {
            // Sales agent / employee
            $empId = $employee ? (int) $employee['id'] : 0;
            $todayAtt = $empId ? Attendance::forDate($empId, today()) : null;
            $stats = [
                ['My Leads', Lead::query()->where('assigned_to', $empId)->whereRaw("status NOT IN ('Won','Lost')")->count(), 'bi-person-lines-fill', '/leads'],
                ['My Bookings (MTD)', Booking::query()->where('agent_id', $empId)->whereRaw('booking_date >= ?', [date('Y-m-01')])->count(), 'bi-journal-check', '/bookings'],
                ['Pending Tasks', Task::query()->where('assigned_to', $empId)->whereIn('status', ['Pending', 'In Progress'])->count(), 'bi-check2-square', '/tasks'],
                ['Open Targets', Target::query()->where('employee_id', $empId)->where('status', 'Active')->count(), 'bi-bullseye', '/targets'],
            ];
            $data['today_attendance'] = $todayAtt;
            $data['my_targets'] = $empId ? Target::withDetails(['employee_id' => $empId, 'status' => 'Active']) : [];
            $data['my_tasks'] = $empId ? Task::withDetails(['assigned_to' => $empId]) : [];
            $data['my_tasks'] = array_slice($data['my_tasks'], 0, 6);
            $data['my_followups'] = $empId ? Lead::query()->where('assigned_to', $empId)->whereRaw('next_followup_date IS NOT NULL')->orderBy('next_followup_date')->limit(6)->get() : [];
        }

        $data['stats'] = $stats;
        $this->view('dashboard/index', $data);
    }
}
