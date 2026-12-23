<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceFeedback extends Model
{
    use HasFactory;

    protected $table = 'service_feedbacks';

    // Options of the feedback WhatsApp Flow
    const ISSUES = [
        'Vehicle not delivered on time',
        'Work not done properly by team',
        'Washing not done properly',
        'Charges not explained to me',
        'Problem not diagnosed properly',
    ];

    protected $fillable = [
        'amc_id',
        'service_id',
        'customer_name',
        'mobile',
        'issues',
        'problem_text',
        'raw_response',
    ];

    protected $casts = [
        'issues' => 'array',
    ];

    public function amcMaster()
    {
        return $this->belongsTo(AmcMaster::class, 'amc_id', 'id');
    }

    public function service()
    {
        return $this->belongsTo(ServiceDetail::class, 'service_id', 'id');
    }
}
