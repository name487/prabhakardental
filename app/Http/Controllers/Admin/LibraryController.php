<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FoodTiming;
use App\Http\Controllers\Controller;
use App\Models\Diagnosis;
use App\Models\LookupOption;
use App\Models\MedicalCondition;
use App\Models\Medicine;
use App\Models\MessageTemplate;
use App\Models\PrescriptionTemplate;
use App\Models\ToothCondition;
use App\Models\Treatment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * One editor for every configurable list. Entries that records refer to are switched off; only unused ones can be deleted.
 */
class LibraryController extends Controller
{
    /**
     * @return array<string, array{title: string, hint: string, model: class-string<Model>, ability: string, columns: list<string>, fields: array<string, array{label: string, type: string, rules: list<mixed>, options?: array<string, string>, help?: string}>}>
     */
    public static function definitions(): array
    {
        $name = ['label' => 'Name', 'type' => 'text', 'rules' => ['required', 'string', 'max:150']];
        $category = ['label' => 'Category', 'type' => 'suggest', 'rules' => ['nullable', 'string', 'max:80']];
        $description = ['label' => 'Description', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:250']];
        $order = ['label' => 'Display order', 'type' => 'number', 'rules' => ['nullable', 'integer', 'between:0,9999']];
        $color = ['label' => 'Colour', 'type' => 'color', 'rules' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/']];
        $short = ['nullable', 'string', 'max:80'];

        return [
            'diagnoses' => ['title' => 'Diagnoses', 'hint' => 'Shown on the consultation screen.', 'model' => Diagnosis::class, 'ability' => 'libraries.clinical',
                'columns' => ['name', 'category', 'description'], 'fields' => compact('name', 'category', 'description')],
            'medicines' => ['title' => 'Medicines', 'hint' => 'The usual dose is filled in when the doctor picks a medicine and can be changed each time.', 'model' => Medicine::class, 'ability' => 'libraries.clinical',
                'columns' => ['name', 'strength', 'form', 'dosage', 'frequency', 'duration', 'food_timing'], 'fields' => [
                    'name' => $name,
                    'strength' => ['label' => 'Strength', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:60']],
                    'form' => ['label' => 'Form', 'type' => 'suggest', 'rules' => ['nullable', 'string', 'max:40']],
                    'category' => $category,
                    'dosage' => ['label' => 'Usual dosage', 'type' => 'lookup:dosage', 'rules' => $short],
                    'frequency' => ['label' => 'Usual frequency', 'type' => 'lookup:frequency', 'rules' => $short],
                    'duration' => ['label' => 'Usual duration', 'type' => 'lookup:duration', 'rules' => $short],
                    'food_timing' => ['label' => 'Food', 'type' => 'select', 'rules' => ['nullable', Rule::enum(FoodTiming::class)], 'options' => collect(FoodTiming::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all()],
                    'instructions' => ['label' => 'Instructions', 'type' => 'lookup:instruction', 'rules' => ['nullable', 'string', 'max:250']],
                    'allergy_keywords' => ['label' => 'Allergy keywords', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:250'], 'help' => 'Comma separated, e.g. penicillin, amoxicillin. The doctor is warned when a recorded allergy matches.'],
                ]],
            'medical-conditions' => ['title' => 'Medical conditions & allergies', 'hint' => 'Tick-boxes on the medical history form.', 'model' => MedicalCondition::class, 'ability' => 'libraries.clinical',
                'columns' => ['name', 'type', 'is_alert'], 'fields' => [
                    'name' => $name,
                    'type' => ['label' => 'Type', 'type' => 'select', 'rules' => ['required', Rule::in(['condition', 'allergy'])], 'options' => ['condition' => 'Condition', 'allergy' => 'Allergy']],
                    'is_alert' => ['label' => 'Highlight to the doctor', 'type' => 'checkbox', 'rules' => ['boolean']],
                    'sort_order' => $order,
                ]],
            'tooth-conditions' => ['title' => 'Tooth conditions', 'hint' => 'Colours and symbols on the dental chart.', 'model' => ToothCondition::class, 'ability' => 'libraries.clinical',
                'columns' => ['color', 'symbol', 'name'], 'fields' => [
                    'name' => $name, 'symbol' => ['label' => 'Symbol', 'type' => 'text', 'rules' => ['required', 'string', 'max:4']], 'color' => $color, 'sort_order' => $order,
                ]],
            'options' => ['title' => 'Drop-down options', 'hint' => 'Choices for complaints, dosage, frequency, duration, advice and similar lists.', 'model' => LookupOption::class, 'ability' => 'libraries.clinical',
                'columns' => ['group', 'value', 'sort_order'], 'fields' => [
                    'group' => ['label' => 'List', 'type' => 'select', 'rules' => ['required', Rule::in(array_keys(self::groups()))], 'options' => self::groups()],
                    'value' => ['label' => 'Option', 'type' => 'text', 'rules' => ['required', 'string', 'max:250']], 'sort_order' => $order,
                ]],
            'treatments' => ['title' => 'Treatments & prices', 'hint' => 'New prices apply to treatments added from now on.', 'model' => Treatment::class, 'ability' => 'libraries.pricing',
                'columns' => ['color', 'name', 'category', 'price', 'per_tooth', 'default_sessions', 'duration_minutes'], 'fields' => [
                    'name' => $name, 'category' => $category, 'description' => $description,
                    'price' => ['label' => 'Price (₹)', 'type' => 'money', 'rules' => ['required', 'numeric', 'between:0,9999999']],
                    'per_tooth' => ['label' => 'Priced per tooth', 'type' => 'checkbox', 'rules' => ['boolean'], 'help' => 'When ticked, each selected tooth becomes its own treatment.'],
                    'default_sessions' => ['label' => 'Usual sessions', 'type' => 'number', 'rules' => ['required', 'integer', 'between:1,100']],
                    'duration_minutes' => ['label' => 'Appointment minutes', 'type' => 'number', 'rules' => ['required', 'integer', 'between:5,480']],
                    'color' => ['label' => 'Calendar colour'] + $color,
                ]],
            'message-templates' => ['title' => 'Reminder messages', 'hint' => 'Use [Patient Name], [Clinic Name], [Clinic Phone], [Date] and [Time].', 'model' => MessageTemplate::class, 'ability' => 'settings.manage',
                'columns' => ['name', 'purpose', 'body'], 'fields' => [
                    'name' => $name,
                    'purpose' => ['label' => 'Used for', 'type' => 'select', 'rules' => ['required', Rule::in(['follow_up', 'appointment'])], 'options' => ['follow_up' => 'Follow-up reminder', 'appointment' => 'Appointment reminder']],
                    'body' => ['label' => 'Message', 'type' => 'textarea', 'rules' => ['required', 'string', 'max:1000']],
                    'provider_template' => ['label' => 'WhatsApp template name', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:100'], 'help' => 'Only for automatic sending: the name approved in WhatsApp Manager.'],
                    'language' => ['label' => 'Template language', 'type' => 'text', 'rules' => ['required', 'string', 'max:10']],
                ]],
        ];
    }

    /** @return array<string, string> */
    public static function groups(): array
    {
        return ['complaint' => 'Chief complaint', 'finding' => 'Examination finding', 'dosage' => 'Dosage', 'frequency' => 'Frequency', 'duration' => 'Duration', 'instruction' => 'Medicine instruction', 'advice' => 'Clinical advice', 'cancel_reason' => 'Cancellation reason', 'contact_outcome' => 'Contact outcome'];
    }

    public function index(Request $request, string $library): View
    {
        $definition = $this->definition($library);
        $search = $definition['columns'][array_search($library === 'options' ? 'value' : 'name', $definition['columns'], true)];
        $entries = $definition['model']::query()
            ->when($request->filled('q'), fn ($q) => $q->whereRaw("lower({$search}) like ?", ['%'.mb_strtolower($request->string('q')->trim()).'%']))
            ->when($library === 'options' && $request->filled('group'), fn ($q) => $q->where('group', $request->input('group')))
            ->orderByDesc('is_active')->when($library === 'options', fn ($q) => $q->orderBy('group')->orderBy('sort_order'), fn ($q) => $q->orderBy($search));

        $suggestions = [];
        foreach ($definition['fields'] as $key => $field) {
            if ($field['type'] === 'suggest') {
                $suggestions[$key] = $definition['model']::query()->whereNotNull($key)->distinct()->orderBy($key)->pluck($key);
            } elseif (str_starts_with($field['type'], 'lookup:')) {
                $suggestions[$key] = LookupOption::query()->active()->where('group', substr($field['type'], 7))->orderBy('sort_order')->pluck('value');
            }
        }

        return view('admin.library', [
            'library' => $library, 'definition' => $definition, 'definitions' => self::definitions(),
            'entries' => $entries->paginate(50)->withQueryString(), 'suggestions' => $suggestions,
        ]);
    }

    public function store(Request $request, string $library): RedirectResponse
    {
        $definition = $this->definition($library);
        $definition['model']::create([...$this->validated($request, $definition, null), 'is_active' => true]);

        return back()->with('status', 'Added.');
    }

    public function update(Request $request, string $library, int $id): RedirectResponse
    {
        $definition = $this->definition($library);
        $entry = $definition['model']::query()->findOrFail($id);
        $entry->update($this->validated($request, $definition, $entry));

        return back()->with('status', 'Saved.');
    }

    public function toggle(string $library, int $id): RedirectResponse
    {
        $entry = $this->definition($library)['model']::query()->findOrFail($id);
        $entry->update(['is_active' => ! $entry->is_active]);

        return back()->with('status', $entry->is_active ? 'Switched on.' : 'Switched off. Existing records keep it.');
    }

    public function destroy(string $library, int $id): RedirectResponse
    {
        $entry = $this->definition($library)['model']::query()->findOrFail($id);
        $inTemplate = $entry instanceof Medicine && PrescriptionTemplate::query()->get()->contains(fn ($template) => collect($template->items)->contains('medicine_id', $id));

        try {
            if (! $inTemplate) {
                DB::transaction(fn () => $entry->delete());

                return back()->with('status', 'Deleted.');
            }
        } catch (QueryException) {
            // A foreign key still points at this entry.
        }

        return back()->withErrors(['library' => 'This entry is used in records or templates, so it cannot be deleted. Switch it off instead.']);
    }

    /** Adds a missing treatment or medicine without leaving the booking, billing or consultation screen. */
    public function quick(Request $request, string $library): JsonResponse
    {
        $medicine = $library === 'medicines';
        Gate::authorize($medicine ? 'libraries.clinical' : 'treatments.add');
        $request->merge(['name' => trim((string) $request->input('name'))]);
        $unique = Rule::unique($library, 'name');
        if ($medicine) {
            $request->filled('strength') ? $unique->where('strength', $request->input('strength')) : $unique->whereNull('strength');
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', $unique],
            ...($medicine
                ? ['strength' => ['nullable', 'string', 'max:60'], 'allergy_keywords' => ['nullable', 'string', 'max:250']]
                : ['price' => ['required', 'numeric', 'between:0,9999999']]),
        ], ['name.unique' => 'This is already in the catalog. If it is not offered here, it has been switched off.']);

        if ($medicine) {
            $entry = Medicine::create([...$data, 'is_active' => true])->refresh();

            return response()->json($entry->forPrescribing(), 201);
        }
        $entry = Treatment::create([...$data, 'is_active' => true])->refresh();

        return response()->json($entry->only(['id', 'name', 'category', 'price', 'per_tooth', 'default_sessions', 'duration_minutes']), 201);
    }

    /** @return array<string, mixed> */
    private function definition(string $library): array
    {
        $definition = self::definitions()[$library] ?? abort(404);
        Gate::authorize($definition['ability']);

        return $definition;
    }

    /**
     * @param  array<string, mixed>  $definition
     * @return array<string, mixed>
     */
    private function validated(Request $request, array $definition, ?Model $entry): array
    {
        $table = (new $definition['model'])->getTable();
        $unique = match ($table) {
            'lookup_options' => ['value', ['group']],
            'medicines' => ['name', ['strength', 'form']],
            'medical_conditions' => ['name', ['type']],
            default => ['name', []],
        };
        $rules = array_map(fn (array $field) => $field['rules'], $definition['fields']);
        $rule = Rule::unique($table, $unique[0])->ignore($entry?->getKey());
        foreach ($unique[1] as $column) {
            $request->filled($column) ? $rule->where($column, $request->input($column)) : $rule->whereNull($column);
        }
        $rules[$unique[0]][] = $rule;

        foreach ($definition['fields'] as $key => $field) {
            if ($field['type'] === 'checkbox') {
                $request->merge([$key => $request->boolean($key)]);
            }
        }
        $data = $request->validate($rules, [$unique[0].'.unique' => 'This entry already exists.']);
        if (array_key_exists('sort_order', $data)) {
            $data['sort_order'] ??= 0;
        }

        return $data;
    }
}
