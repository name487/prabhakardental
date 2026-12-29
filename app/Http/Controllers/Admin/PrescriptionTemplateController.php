<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FoodTiming;
use App\Http\Controllers\Controller;
use App\Models\LookupOption;
use App\Models\Medicine;
use App\Models\PrescriptionTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PrescriptionTemplateController extends Controller
{
    public function index(): View
    {
        return view('admin.templates', [
            'templates' => PrescriptionTemplate::query()->orderByDesc('is_active')->orderBy('name')->get(),
            'medicines' => Medicine::query()->orderBy('name')->get()->map(fn (Medicine $m) => [
                'id' => $m->id, 'label' => $m->label(), 'active' => $m->is_active, 'dosage' => $m->dosage, 'frequency' => $m->frequency,
                'duration' => $m->duration, 'food_timing' => $m->food_timing?->value, 'instructions' => $m->instructions,
            ]),
            'options' => LookupOption::query()->active()->orderBy('sort_order')->get()->groupBy('group')->map->pluck('value'),
            'foodTimings' => collect(FoodTiming::cases())->map(fn ($t) => ['value' => $t->value, 'label' => $t->label()]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        PrescriptionTemplate::create([...$this->validated($request, null), 'is_active' => true]);

        return back()->with('status', 'Template added.');
    }

    public function update(Request $request, PrescriptionTemplate $template): RedirectResponse
    {
        $template->update($this->validated($request, $template));

        return back()->with('status', 'Template saved.');
    }

    public function toggle(PrescriptionTemplate $template): RedirectResponse
    {
        $template->update(['is_active' => ! $template->is_active]);

        return back()->with('status', 'Template updated.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?PrescriptionTemplate $template): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('prescription_templates')->ignore($template?->id)],
            'clinical_advice' => ['nullable', 'string', 'max:250'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.medicine_id' => ['required', 'integer', 'exists:medicines,id'],
            'items.*.dosage' => ['nullable', 'string', 'max:80'],
            'items.*.frequency' => ['nullable', 'string', 'max:80'],
            'items.*.duration' => ['nullable', 'string', 'max:80'],
            'items.*.food_timing' => ['nullable', Rule::enum(FoodTiming::class)],
            'items.*.instructions' => ['nullable', 'string', 'max:250'],
        ], ['items.required' => 'Add at least one medicine.']);
        $data['items'] = array_map(fn (array $item) => [...$item, 'medicine_id' => (int) $item['medicine_id']], array_values($data['items']));

        return $data;
    }
}
