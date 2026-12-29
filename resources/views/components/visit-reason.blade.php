{{-- Visit type and main complaint, asked whenever someone joins the queue. --}}
@props(['complaints', 'type' => 'new', 'field' => 'type', 'complaint' => ''])
<div class="space-y-4" x-data="{ complaint: @js(old('complaint', $complaint) ?? '') }">
    <fieldset><legend class="label">Visit type</legend><div class="flex flex-wrap gap-2">@foreach (\App\Enums\VisitType::cases() as $case)<label class="tick"><input type="radio" name="{{ $field }}" value="{{ $case->value }}" @checked(old($field, $type) === $case->value)>{{ $case->label() }}</label>@endforeach</div></fieldset>
    <div><p class="label">Main complaint</p><div class="mb-2 flex flex-wrap gap-2">@foreach ($complaints as $option)<button type="button" class="chip" :class="complaint === @js($option) && 'chip-on'" @click="complaint = @js($option)">{{ $option }}</button>@endforeach</div>
        <input name="complaint" class="input" x-model="complaint" maxlength="250" aria-label="Main complaint" placeholder="Or type here"></div>
</div>
