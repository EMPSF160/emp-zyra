<?php

namespace App\Services;

use App\Models\Employee;

class EmployeeIdService
{
    public function generateNext(string $prefix = 'ZY'): string
    {
        $latest = Employee::where('employee_id', 'like', $prefix . '%')
            ->orderByDesc('employee_id')
            ->value('employee_id');

        if (!$latest) {
            return $prefix . '520';
        }

        $numInt = (int) substr($latest, strlen($prefix));
        if ($numInt < 520) {
            return $prefix . '520';
        }

        return $prefix . ($numInt + 1);
    }
}
