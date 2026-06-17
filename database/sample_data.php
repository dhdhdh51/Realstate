<?php

declare(strict_types=1);

use App\Models\User;
use App\Models\Employee;
use App\Models\Department;
use App\Models\Shift;
use App\Models\SalaryStructure;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Property;
use App\Models\Target;
use App\Models\Task;

/**
 * Seeds a realistic demo dataset so every dashboard has content on first run.
 *
 * @param array<string,int> $roleIds  role slug => id
 */
function seedSampleData(array $roleIds): array
{
    $deptByName = [];
    foreach (Department::all() as $d) {
        $deptByName[$d['name']] = (int) $d['id'];
    }
    $shifts = Shift::all();
    $generalShift = $shifts[0]['id'] ?? null;
    $fieldShift = $shifts[1]['id'] ?? $generalShift;

    // ---- HR Manager ----
    $hrUser = User::createUser(['name' => 'Priya Nair', 'email' => 'hr@realestate.test', 'password' => 'Hr@12345', 'role_id' => $roleIds['hr'], 'phone' => '9810000001', 'is_active' => 1]);
    $hrEmp = Employee::create([
        'user_id' => $hrUser, 'employee_code' => Employee::nextCode(), 'full_name' => 'Priya Nair',
        'mobile' => '9810000001', 'email' => 'hr@realestate.test', 'gender' => 'Female',
        'joining_date' => date('Y-m-d', strtotime('-2 years')), 'department_id' => $deptByName['HR'] ?? null,
        'designation' => 'HR Manager', 'shift_id' => $generalShift, 'branch' => 'Head Office', 'employment_status' => 'Active',
    ]);
    SalaryStructure::create(['employee_id' => $hrEmp, 'basic' => 35000, 'hra' => 14000, 'conveyance' => 3000, 'medical' => 2000, 'special_allowance' => 6000, 'pf' => 1800, 'professional_tax' => 200, 'effective_from' => date('Y-m-d', strtotime('-2 years')), 'is_active' => 1]);

    // ---- Sales Manager ----
    $mgrUser = User::createUser(['name' => 'Rajesh Khanna', 'email' => 'manager@realestate.test', 'password' => 'Manager@12345', 'role_id' => $roleIds['manager'], 'phone' => '9810000002', 'is_active' => 1]);
    $mgrEmp = Employee::create([
        'user_id' => $mgrUser, 'employee_code' => Employee::nextCode(), 'full_name' => 'Rajesh Khanna',
        'mobile' => '9810000002', 'email' => 'manager@realestate.test', 'gender' => 'Male',
        'joining_date' => date('Y-m-d', strtotime('-18 months')), 'department_id' => $deptByName['Sales'] ?? null,
        'designation' => 'Sales Manager', 'shift_id' => $generalShift, 'branch' => 'Head Office', 'employment_status' => 'Active',
    ]);
    SalaryStructure::create(['employee_id' => $mgrEmp, 'basic' => 45000, 'hra' => 18000, 'conveyance' => 3000, 'medical' => 2000, 'special_allowance' => 12000, 'pf' => 1800, 'professional_tax' => 200, 'effective_from' => date('Y-m-d', strtotime('-18 months')), 'is_active' => 1]);
    Department::update($deptByName['Sales'], ['manager_id' => $mgrEmp]);

    // ---- Sales Agents ----
    $agents = [];
    $agentSeed = [
        ['Amit Sharma', 'agent1@realestate.test', '9810000003'],
        ['Sneha Patel', 'agent2@realestate.test', '9810000004'],
        ['Vikram Singh', 'agent3@realestate.test', '9810000005'],
    ];
    foreach ($agentSeed as $i => [$name, $email, $phone]) {
        $u = User::createUser(['name' => $name, 'email' => $email, 'password' => 'Agent@12345', 'role_id' => $roleIds['sales_agent'], 'phone' => $phone, 'is_active' => 1]);
        $e = Employee::create([
            'user_id' => $u, 'employee_code' => Employee::nextCode(), 'full_name' => $name,
            'mobile' => $phone, 'email' => $email, 'gender' => $i === 1 ? 'Female' : 'Male',
            'joining_date' => date('Y-m-d', strtotime('-' . (6 + $i) . ' months')),
            'department_id' => $deptByName['Sales'] ?? null, 'designation' => 'Sales Executive',
            'manager_id' => $mgrEmp, 'shift_id' => $fieldShift, 'branch' => 'Head Office', 'employment_status' => 'Active',
        ]);
        SalaryStructure::create(['employee_id' => $e, 'basic' => 22000, 'hra' => 8800, 'conveyance' => 2400, 'medical' => 1500, 'special_allowance' => 3300, 'pf' => 1800, 'professional_tax' => 200, 'effective_from' => date('Y-m-d', strtotime('-6 months')), 'is_active' => 1]);
        $agents[] = $e;

        // Monthly revenue target
        Target::create([
            'employee_id' => $e, 'department_id' => $deptByName['Sales'] ?? null, 'assigned_by' => $mgrUser,
            'period_type' => 'Monthly', 'category' => 'Revenue', 'target_value' => 5000000,
            'achieved_value' => rand(1500000, 4800000), 'start_date' => date('Y-m-01'),
            'end_date' => date('Y-m-t'), 'status' => 'Active', 'notes' => 'Monthly sales revenue target',
        ]);
    }

    // ---- Properties ----
    $props = [
        ['Maharaja Heights', 'Apartment', 'Whitefield', 'Bengaluru', 8500000, '1450 sqft', 'Clubhouse, Gym, Pool, Kids Play Area'],
        ['Crown Villas', 'Villa', 'Sarjapur Road', 'Bengaluru', 18500000, '3200 sqft', 'Private Garden, Smart Home, Solar'],
        ['Imperial Business Bay', 'Commercial', 'MG Road', 'Bengaluru', 25000000, '2000 sqft', 'Conference Hall, 24x7 Security'],
        ['Green County Plots', 'Plot', 'Devanahalli', 'Bengaluru', 4200000, '1200 sqft', 'Gated Community, Park'],
    ];
    $propIds = [];
    foreach ($props as [$name, $type, $loc, $city, $price, $size, $am]) {
        $propIds[] = Property::create([
            'project_name' => $name, 'property_type' => $type, 'location' => $loc, 'city' => $city,
            'price' => $price, 'size' => $size, 'amenities' => $am, 'rera_number' => 'PRM/KA/RERA/1251/309/PR/' . rand(100000, 999999),
            'status' => 'Available', 'description' => "$type project in $loc, $city.",
        ]);
    }

    // ---- Leads ----
    $leadSeed = [
        ['Karan Mehta', '9700000010', 'karan@example.com', 9000000, 'Whitefield', 'Apartment', 'Website', 'New'],
        ['Divya Rao', '9700000011', 'divya@example.com', 20000000, 'Sarjapur Road', 'Villa', 'Facebook Ads', 'Contacted'],
        ['Suresh Kumar', '9700000012', 'suresh@example.com', 5000000, 'Devanahalli', 'Plot', 'Referral', 'Interested'],
        ['Anita Joseph', '9700000013', 'anita@example.com', 26000000, 'MG Road', 'Commercial', 'Google Ads', 'Site Visit Scheduled'],
        ['Mohan Das', '9700000014', 'mohan@example.com', 8000000, 'Whitefield', 'Apartment', 'WhatsApp', 'Negotiation'],
        ['Fatima Sheikh', '9700000015', 'fatima@example.com', 19000000, 'Sarjapur Road', 'Villa', '99acres', 'Won'],
    ];
    foreach ($leadSeed as $i => [$name, $mobile, $email, $budget, $loc, $type, $src, $status]) {
        $agent = $agents[$i % count($agents)];
        $leadId = Lead::create([
            'lead_code' => Lead::nextCode(), 'name' => $name, 'mobile' => $mobile, 'email' => $email,
            'budget' => $budget, 'preferred_location' => $loc, 'property_type' => $type, 'source' => $src,
            'assigned_to' => $agent, 'status' => $status, 'next_followup_date' => date('Y-m-d', strtotime('+' . ($i + 1) . ' days')),
            'notes' => 'Imported demo lead.', 'created_by' => null,
        ]);
        LeadActivity::add($leadId, 'note', "Lead created from $src.");

        Task::create([
            'title' => "Follow up with $name", 'description' => 'Call and share project brochure.',
            'type' => 'Follow-Up', 'assigned_to' => $agent, 'assigned_by' => $mgrUser, 'lead_id' => $leadId,
            'priority' => 'Medium', 'due_date' => date('Y-m-d 11:00:00', strtotime('+' . ($i + 1) . ' days')), 'status' => 'Pending',
        ]);
    }

    return [
        'employees' => Employee::count(),
        'leads' => Lead::count(),
        'properties' => count($propIds),
    ];
}
