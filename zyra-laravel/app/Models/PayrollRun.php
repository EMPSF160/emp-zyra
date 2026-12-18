<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollRun extends Model
{
    protected $table = 'payroll_runs';

    protected $fillable = [
        'period_start',
        'period_end',
        'status',
        'created_by_user_id',
    ];
}
