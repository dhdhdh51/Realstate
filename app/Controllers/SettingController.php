<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Setting;
use App\Models\Holiday;
use App\Services\Upload;

class SettingController extends Controller
{
    public function index(): void
    {
        $this->view('settings/index', [
            'pageTitle' => 'Branding & Settings',
            'active' => 'settings',
            'brand' => Setting::branding(),
            'attendance' => $this->attendanceSettings(),
            'holidays' => Holiday::forYear((int) date('Y')),
        ]);
    }

    public function saveBranding(): void
    {
        $this->validateCsrf();

        $textKeys = [
            'company_name', 'primary_color', 'dark_color', 'light_color', 'accent_color',
            'company_address', 'company_phone', 'company_email', 'gst_number', 'rera_number',
            'website_url', 'currency_symbol', 'salary_slip_footer', 'email_branding', 'whatsapp_branding',
        ];
        foreach ($textKeys as $key) {
            $val = $this->request->input($key);
            if ($val !== null) {
                Setting::set($key, (string) $val, 'branding');
            }
        }

        // File uploads
        $fileKeys = ['logo', 'favicon', 'login_background', 'salary_slip_logo', 'authorized_signature'];
        foreach ($fileKeys as $key) {
            $file = $this->request->file($key);
            if ($file && !empty($file['name'])) {
                try {
                    $path = Upload::image($file, 'branding');
                    if ($path) {
                        Setting::set($key, $path, 'branding', 'image');
                    }
                } catch (\RuntimeException $e) {
                    $this->flashError(ucfirst($key) . ': ' . $e->getMessage());
                    $this->back();
                }
            }
        }

        $this->audit('update', 'Settings', 'Updated branding configuration.');
        $this->flashSuccess('Branding updated successfully. The new look is applied instantly.');
        $this->back();
    }

    public function saveAttendance(): void
    {
        $this->validateCsrf();
        $keys = [
            'att_grace_minutes', 'att_max_late_per_month', 'att_auto_halfday_after_late',
            'att_min_full_day_hours', 'att_min_half_day_hours', 'att_overtime_rate', 'att_auto_absent',
        ];
        foreach ($keys as $key) {
            $val = $this->request->input($key);
            if ($val !== null) {
                Setting::set($key, (string) $val, 'attendance');
            }
        }
        $this->audit('update', 'Settings', 'Updated attendance rules.');
        $this->flashSuccess('Attendance rules updated.');
        $this->back();
    }

    public function saveHoliday(): void
    {
        $this->validateCsrf();
        $title = trim((string) $this->request->input('title'));
        $date = $this->request->input('holiday_date');
        if ($title && $date) {
            Holiday::create([
                'title' => $title,
                'holiday_date' => $date,
                'type' => $this->request->input('type', 'Public'),
                'is_active' => 1,
            ]);
            $this->flashSuccess('Holiday added.');
        }
        $this->back();
    }

    private function attendanceSettings(): array
    {
        return [
            'att_grace_minutes' => setting('att_grace_minutes', 15),
            'att_max_late_per_month' => setting('att_max_late_per_month', 3),
            'att_auto_halfday_after_late' => setting('att_auto_halfday_after_late', 2),
            'att_min_full_day_hours' => setting('att_min_full_day_hours', 8),
            'att_min_half_day_hours' => setting('att_min_half_day_hours', 4),
            'att_overtime_rate' => setting('att_overtime_rate', 1.5),
            'att_auto_absent' => setting('att_auto_absent', 1),
        ];
    }
}
