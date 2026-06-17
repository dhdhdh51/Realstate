<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class EmployeeDocument extends Model
{
    protected static string $table = 'employee_documents';
    protected static array $fillable = ['employee_id', 'doc_type', 'file_path', 'original_name', 'uploaded_by'];

    public static function forEmployee(int $employeeId): array
    {
        return self::query()->where('employee_id', $employeeId)->orderBy('id', 'DESC')->get();
    }
}
