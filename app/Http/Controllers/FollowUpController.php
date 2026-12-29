<?php

namespace App\Http\Controllers;

use App\Enums\FollowUpStatus;
use App\Enums\TreatmentStatus;
use App\Models\ContactLog;
use App\Models\FollowUp;
use App\Models\LookupOption;
use App\Models\MessageTemplate;
use App\Models\Patient;
use App\Models\PatientTreatment;
use App\Services\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FollowUpController extends Controller
{
    public const TABS = ['today' => "Today's follow-ups", 'tomorrow' => "Tomorrow's follow-ups", 'upcoming' => 'Upcoming', 'overdue' => 'Overdue', 'sessions' => 'Pending treatment sessions'];

    public function index(Request $request, WhatsAppService $whatsApp): View
    {
        $tab = array_key_exists($request->input('tab', ''), self::TABS) ? $request->input('tab') : 'today';
        $query = fn (string $which) => FollowUp::query()->whereIn('status', FollowUpStatus::open())
            ->when($which === 'today', fn ($q) => $q->whereDate('due_date', today()))
            ->when($which === 'tomorrow', fn ($q) => $q->whereDate('due_date', today()->addDay()))
            ->when($which === 'upcoming', fn ($q) => $q->whereDate('due_date', '>', today()->addDay()))
            ->when($which === 'overdue', fn ($q) => $q->whereDate('due_date', '<', today()));
        $sessions = PatientTreatment::query()->whereIn('status', [TreatmentStatus::Planned, TreatmentStatus::InProgress]);
        $counts = collect(self::TABS)->map(fn ($label, $key) => $key === 'sessions' ? (clone $sessions)->count() : $query($key)->count());

        return view('follow-ups.index', [
            'tab' => $tab, 'tabs' => self::TABS, 'counts' => $counts, 'whatsApp' => $whatsApp,
            'followUps' => $tab === 'sessions' ? null : $query($tab)->with(['patient', 'appointment', 'contactLogs' => fn ($q) => $q->latest('id')])->orderBy('due_date')->paginate(25)->withQueryString(),
            'sessions' => $tab !== 'sessions' ? null : $sessions->with(['patient', 'teeth'])->withCount('sessions')->orderByRaw('next_session_date is null')->orderBy('next_session_date')->paginate(25)->withQueryString(),
            'templates' => MessageTemplate::query()->active()->where('purpose', 'follow_up')->orderBy('name')->get(),
            'outcomes' => LookupOption::query()->active()->where('group', 'contact_outcome')->orderBy('sort_order')->pluck('value'),
        ]);
    }

    public function store(Request $request, Patient $patient): RedirectResponse
    {
        $data = $request->validate(['due_date' => ['required', 'date', 'after_or_equal:today'], 'reason' => ['nullable', 'string', 'max:200']]);
        $patient->followUps()->create([...$data, 'status' => FollowUpStatus::Pending, 'created_by' => $request->user()->id]);

        return back()->with('status', 'Follow-up added.');
    }

    public function update(Request $request, FollowUp $followUp): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['completed', 'cancelled', 'pending'])],
            'due_date' => ['nullable', 'required_if:status,pending', 'date', 'after_or_equal:today'],
        ]);
        abort_unless(in_array($followUp->status, FollowUpStatus::open(), true), 409, 'This follow-up is already closed.');
        if ($data['status'] === 'pending') {
            $followUp->update(['due_date' => $data['due_date']]);
        } else {
            $followUp->update(['status' => $data['status'], 'completed_at' => $data['status'] === 'completed' ? now() : null]);
        }

        return back()->with('status', 'Follow-up updated.');
    }

    /** Records a phone call or a message the user sent by hand. */
    public function contact(Request $request, FollowUp $followUp): RedirectResponse
    {
        $data = $request->validate(['channel' => ['required', Rule::in(['call', 'whatsapp_manual'])], 'outcome' => ['required', 'string', 'max:40'], 'message' => ['nullable', 'string', 'max:1000']]);
        ContactLog::create([...$data, 'patient_id' => $followUp->patient_id, 'follow_up_id' => $followUp->id, 'user_id' => $request->user()->id]);

        return back()->with('status', 'Contact recorded.');
    }

    public function whatsapp(Request $request, FollowUp $followUp, WhatsAppService $whatsApp): RedirectResponse
    {
        $data = $request->validate(['template_id' => ['required', 'exists:message_templates,id']]);
        $log = $whatsApp->send(MessageTemplate::findOrFail($data['template_id']), $followUp->patient, $followUp, $request->user());

        return $log->outcome === 'sent' ? back()->with('status', 'WhatsApp message sent.') : back()->withErrors(['whatsapp' => $log->error]);
    }
}
