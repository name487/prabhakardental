<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientTreatmentTooth extends Model
{
    protected $guarded = ['id'];

    public $timestamps = false;

    protected $table = 'patient_treatment_teeth';

    /** @return BelongsTo<PatientTreatment, $this> */
    public function patientTreatment(): BelongsTo
    {
        return $this->belongsTo(PatientTreatment::class);
    }
}
