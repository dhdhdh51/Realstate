<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;

class ReportController extends Controller
{
    public function index(): void
    {
        $db = Database::instance();

        // Lead source performance
        $leadSources = $db->select(
            "SELECT source, COUNT(*) total,
                    SUM(CASE WHEN status = 'Won' THEN 1 ELSE 0 END) won
             FROM leads GROUP BY source ORDER BY total DESC"
        );

        // Agent performance
        $agentPerf = $db->select(
            "SELECT e.full_name,
                    (SELECT COUNT(*) FROM leads WHERE assigned_to = e.id) leads,
                    (SELECT COUNT(*) FROM leads WHERE assigned_to = e.id AND status = 'Won') won,
                    (SELECT COALESCE(SUM(total_amount),0) FROM bookings WHERE agent_id = e.id) sales
             FROM employees e
             WHERE e.id IN (SELECT DISTINCT assigned_to FROM leads WHERE assigned_to IS NOT NULL)
             ORDER BY sales DESC"
        );

        // Department salary cost (current active structures)
        $deptCost = $db->select(
            "SELECT d.name, COUNT(e.id) headcount,
                    COALESCE(SUM(s.basic + s.hra + s.conveyance + s.medical + s.special_allowance + s.other_allowance),0) gross
             FROM departments d
             LEFT JOIN employees e ON e.department_id = d.id
             LEFT JOIN salary_structures s ON s.employee_id = e.id AND s.is_active = 1
             GROUP BY d.id, d.name ORDER BY gross DESC"
        );

        // Booking / collection summary
        $salesSummary = $db->selectOne(
            "SELECT COUNT(*) bookings, COALESCE(SUM(total_amount),0) value FROM bookings WHERE status != 'Cancelled'"
        );
        $collection = (float) $db->selectOne("SELECT COALESCE(SUM(amount),0) s FROM payments")['s'];

        // Property inventory
        $inventory = $db->select("SELECT status, COUNT(*) c FROM properties GROUP BY status");

        $this->view('reports/index', [
            'pageTitle' => 'Reports & Analytics',
            'active' => 'reports',
            'leadSources' => $leadSources,
            'agentPerf' => $agentPerf,
            'deptCost' => $deptCost,
            'salesSummary' => $salesSummary,
            'collection' => $collection,
            'inventory' => $inventory,
        ]);
    }
}
