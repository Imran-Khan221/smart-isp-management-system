<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $fillable = [
        'user_id',
        'pop_id',
        'employee_code',
        'name',
        'date_of_birth',
        'gender',
        'phone',
        'office_phone',
        'guardian_phone',
        'marital_status',
        'email',
        'facebook_link',
        'reference',
        'district',
        'upazila',
        'working_experience',
        'department',
        'designation',
        'salary',
        'joining_date',
        'nid_number',
        'address',
        'present_address',
        'permanent_address',
        'attendance_device',
        'punch_card_id',
        'in_time',
        'out_time',
        'last_degree',
        'institution_board',
        'passing_year',
        'image_path',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'salary' => 'decimal:2',
            'joining_date' => 'date',
            'date_of_birth' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pop(): BelongsTo
    {
        return $this->belongsTo(Pop::class);
    }

    public function assignedTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class, 'assigned_to');
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(EmployeeLeave::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(EmployeeTask::class);
    }
}
