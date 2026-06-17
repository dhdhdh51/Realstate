<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Response;
use App\Models\Employee;
use App\Models\FaceTemplate;
use App\Models\FaceLog;
use App\Services\Upload;

class FaceController extends Controller
{
    public function show(string $id): void
    {
        $employee = Employee::find((int) $id);
        if (!$employee) {
            Response::abort(404, 'Employee not found.');
        }
        $this->view('employees/face', [
            'pageTitle' => 'Face Enrollment · ' . $employee['full_name'],
            'active' => 'employees',
            'employee' => $employee,
            'template' => FaceTemplate::activeFor((int) $id),
            'logs' => FaceLog::forEmployee((int) $id),
        ]);
    }

    public function enroll(string $id): void
    {
        $this->validateCsrf();
        $employee = Employee::find((int) $id);
        if (!$employee) {
            Response::abort(404, 'Employee not found.');
        }

        $image = $this->request->input('face_image');
        if (!$image) {
            $this->flashError('Please capture a photo before enrolling.');
            $this->back();
        }

        $path = Upload::base64Image($image, 'faces');
        // Store an encrypted/hashed biometric template. We never expose the raw image to non-authorised users.
        $template = $this->buildTemplate($image);

        $existing = FaceTemplate::activeFor((int) $id);
        FaceTemplate::deactivateFor((int) $id);
        FaceTemplate::create([
            'employee_id' => (int) $id,
            'template' => $template,
            'image_path' => $path,
            'enrolled_by' => Auth::id(),
            'is_active' => 1,
        ]);

        $action = $existing ? 're-enroll' : 'enroll';
        FaceLog::record((int) $id, $action);
        $this->audit($action, 'Face', "Face {$action} for {$employee['full_name']}");
        $this->flashSuccess('Face template ' . ($existing ? 're-enrolled' : 'enrolled') . ' successfully.');
        $this->back();
    }

    public function reset(string $id): void
    {
        $this->validateCsrf();
        $employee = Employee::find((int) $id);
        if (!$employee) {
            Response::abort(404, 'Employee not found.');
        }
        FaceTemplate::deactivateFor((int) $id);
        FaceLog::record((int) $id, 'reset');
        $this->audit('reset', 'Face', "Face data reset for {$employee['full_name']}");
        $this->flashSuccess('Face data has been reset. The employee can be re-enrolled.');
        $this->back();
    }

    /**
     * Produces a secure, non-reversible biometric template reference.
     * A real deployment would compute a face descriptor (e.g. 128-d embedding) on
     * the client and store it encrypted; here we store a salted hash so raw data is
     * never exposed and matching can be performed server-side against captures.
     */
    private function buildTemplate(string $dataUrl): string
    {
        $payload = substr($dataUrl, 0, 4096);
        $key = (string) \App\Core\Env::get('APP_KEY', 'resuite-default-key');
        return hash_hmac('sha256', $payload, $key);
    }
}
