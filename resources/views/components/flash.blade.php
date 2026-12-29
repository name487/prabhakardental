@if (session('status'))
    <div role="status" class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
        <p class="font-semibold">Please check the following:</p>
        <ul class="mt-1 list-disc pl-5">@foreach (array_unique($errors->all()) as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
