<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Enums\VisitStatus;
use App\Enums\VisitType;
use App\Models\Appointment;
use App\Models\FollowUp;
use App\Models\LookupOption;
use App\Models\Patient;
use App\Models\Setting;
use App\Models\Treatment;
use App\Services\AppointmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function __construct(private AppointmentService $appointments) {}

    public function index(Request $request): View
    {
        $request->validate(['date' => ['nullable', 'date_format:Y-m-d'], 'view' => ['nullable', Rule::in(['day', 'week', 'month'])], 'treatment' => ['nullable', 'integer'], 'show' => ['nullable', Rule::in(['follow_up', 'new', 'repeat'])]]);
        $view = $request->input('view', 'week');
        $date = Carbon::parse($request->input('date', today()->toDateString()));
        [$from, $to] = match ($view) {
            'day' => [$date->copy(), $date->copy()],
            'week' => [$date->copy()->startOfWeek(), $date->copy()->endOfWeek()],
            'month' => [$date->copy()->startOfMonth()->startOfWeek(), $date->copy()->endOfMonth()->endOfWeek()],
        };

        $show = $request->input('show');
        $days = [];
        for ($day = $from->copy()->startOfDay(); $day <= $to; $day->addDay()) {
            $days[] = $day->copy();
        }

        return view($request->hasHeader('X-Background') ? 'appointments.calendar-live' : 'appointments.index', [
            'view' => $view, 'date' => $date, 'days' => $days,
            'byDay' => Appointment::query()->with(['patient' => fn ($query) => $query->withExists(['visits as is_repeat' => fn ($visits) => $visits->where('status', VisitStatus::Completed)]), 'treatment'])
                ->where('starts_at', '>=', $from->copy()->startOfDay())->where('starts_at', '<=', $to->copy()->endOfDay())
                ->when($request->integer('treatment'), fn ($query, $id) => $query->where('treatment_id', $id))
                ->when($show === 'repeat', fn ($query) => $query->whereHas('patient.visits', fn ($visits) => $visits->where('status', VisitStatus::Completed)))
                ->when($show && $show !== 'repeat', fn ($query) => $query->where('type', $show))
                ->orderBy('starts_at')->get()->groupBy(fn (Appointment $a) => $a->starts_at->toDateString()),
            'slots' => $view === 'day' ? $this->appointments->slots($date) : [],
            'treatments' => Treatment::query()->active()->orderBy('name')->get(['id', 'name', 'color']),
            'previous' => match ($view) {
                'day' => $date->copy()->subDay(), 'week' => $date->copy()->subWeek(), 'month' => $date->copy()->startOfMonth()->subMonth()
            },
            'next' => match ($view) {
                'day' => $date->copy()->addDay(), 'week' => $date->copy()->addWeek(), 'month' => $date->copy()->startOfMonth()->addMonth()
            },
        ]);
    }

    public function create(Request $request): View
    {
        $followUp = FollowUp::query()->with(['patient', 'patientTreatment'])->find($request->integer('follow_up'));

        // Booking again after a cancelled or missed appointment starts from the same details.
        $again = Appointment::query()->with('patient')->find($request->integer('again'));

        return $this->form(null, $followUp?->patient ?? $again?->patient ?? Patient::query()->find($request->integer('patient')), $followUp, $request->input('date'), $request->input('time'), $again);
    }

    public function show(Appointment $appointment): View
    {
        $appointment->load(['patient.latestHistory.conditions', 'treatment', 'visit.consultation', 'followUp', 'creator']);

        return view('appointments.show', [
            'appointment' => $appointment, 'patient' => $appointment->patient,
            'repeat' => $appointment->patient->visits()->where('status', VisitStatus::Completed)->count(),
            'cancelReasons' => LookupOption::query()->active()->where('group', 'cancel_reason')->orderBy('sort_order')->pluck('value'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'patient_id' => ['required', Rule::exists('patients', 'id')->whereNull('archived_at')],
            'follow_up_id' => ['nullable', 'integer'], ...$this->rules(),
        ], ['patient_id.required' => 'Choose a patient.']);
        $appointment = $this->appointments->book($data, $request->user());

        $consultation = $request->integer('consultation') ? $appointment->patient->consultations()->find($request->integer('consultation')) : null;

        if ($request->input('back') === 'patient') {
            return redirect()->route('patients.show', $appointment->patient)->with('status', 'Appointment booked for '.$appointment->starts_at->format('d M Y, h:i A').'.');
        }

        return redirect()->to($consultation && $request->user()->can('clinical.manage') ? route('consultations.show', $consultation).'#followup' : route('appointments.index', ['date' => $appointment->starts_at->toDateString()]))
            ->with('status', 'Booked '.$appointment->patient->name.' for '.$appointment->starts_at->format('d M Y, h:i A').'.');
    }

    public function edit(Appointment $appointment): View
    {
        return $this->form($appointment->load('patient'), $appointment->patient, null, $appointment->starts_at->toDateString(), $appointment->starts_at->format('H:i'));
    }

    public function update(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->appointments->reschedule($appointment, $request->validate($this->rules()));

        return redirect()->route('appointments.index', ['date' => $appointment->refresh()->starts_at->toDateString()])->with('status', 'Appointment updated.');
    }

    public function close(Request $request, Appointment $appointment): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([AppointmentStatus::Cancelled->value, AppointmentStatus::NoShow->value])],
            'cancel_reason' => ['nullable', 'string', 'max:200'],
        ]);
        $this->appointments->close($appointment, AppointmentStatus::from($data['status']), $data['cancel_reason'] ?? null);

        return redirect()->route('appointments.index', ['date' => $appointment->starts_at->toDateString()])
            ->with('status', $data['status'] === 'cancelled' ? 'Appointment cancelled.' : 'Marked as no show.');
    }

    public function slots(Request $request): JsonResponse
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d'], 'except' => ['nullable', 'integer']]);

        return response()->json($this->appointments->slots(Carbon::parse($data['date']), $data['except'] ?? null));
    }

    private function form(?Appointment $appointment, ?Patient $patient, ?FollowUp $followUp, ?string $date, ?string $time, ?Appointment $again = null): View
    {
        return view('appointments.form', [
            'appointment' => $appointment, 'patient' => $patient, 'followUp' => $followUp, 'source' => $appointment ?? $again,
            'date' => $date ?: ($followUp && $followUp->due_date->isFuture() ? $followUp->due_date->toDateString() : today()->toDateString()),
            'time' => $time, 'types' => VisitType::cases(),
            'treatments' => Treatment::query()->active()->orderBy('name')->get(['id', 'name', 'duration_minutes']),
            'complaints' => LookupOption::query()->active()->where('group', 'complaint')->orderBy('sort_order')->pluck('value'),
            'slotMinutes' => Setting::int('slot_minutes'),
        ]);
    }

    /** @return array<string, mixed> */
    private function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'time' => ['required', 'date_format:H:i'],
            'duration' => ['required', 'integer', 'between:5,480'],
            'type' => ['required', Rule::enum(VisitType::class)],
            'treatment_id' => ['nullable', 'exists:treatments,id'],
            'complaint' => ['nullable', 'string', 'max:250'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
