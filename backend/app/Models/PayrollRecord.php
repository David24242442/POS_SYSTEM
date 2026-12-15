<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollRecord extends Model
{
    protected $connection = 'mysql_client';

    protected $fillable = [
        'branch_id',
        'user_id',
        'employee_name',
        'designation',
        'pay_period',
        'base_salary',
        'bonus',
        'overtime_hours',
        'overtime_rate',
        'overtime_pay',
        'deductions',
        'net_pay',
        'status',
        'paid_at',
        'notes',
    ];

    protected $casts = [
        'base_salary' => 'float',
        'bonus' => 'float',
        'overtime_hours' => 'float',
        'overtime_rate' => 'float',
        'overtime_pay' => 'float',
        'deductions' => 'float',
        'net_pay' => 'float',
        'paid_at' => 'datetime',
    ];
}
