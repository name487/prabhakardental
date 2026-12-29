<div class="rise">
    <x-patient-aside :patient="$patient"/>
    <a class="btn btn-primary mt-3" href="{{ route('visits.create', ['patient' => $patient->id]) }}">Continue with {{ $patient->name }}</a>
</div>
