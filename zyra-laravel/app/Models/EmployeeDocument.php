<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeDocument extends Model
{
    public $timestamps = false;

    protected $table = 'employee_documents';

    protected $fillable = [
        'employee_id',
        'doc_type',
        'file_path',
        'uploaded_at',
    ];
}
