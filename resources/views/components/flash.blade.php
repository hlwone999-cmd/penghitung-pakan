@if (session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)"
         class="mb-4 flex items-start gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
        <x-icon name="check" class="w-5 h-5 shrink-0"/> <span class="flex-1">{{ session('success') }}</span>
        <button @click="show=false" class="text-emerald-700"><x-icon name="x" class="w-4 h-4"/></button>
    </div>
@endif
@if ($errors->any())
    <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
        <div class="flex items-center gap-2 font-semibold"><x-icon name="alert" class="w-5 h-5"/> Periksa kembali isian:</div>
        <ul class="mt-1 list-disc pl-8">
            @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul>
    </div>
@endif
