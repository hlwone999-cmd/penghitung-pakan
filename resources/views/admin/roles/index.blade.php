<x-app-layout title="Peran & Izin">
    <div class="mb-6"><h1 class="page-title">Peran &amp; <span class="page-title-accent">hak akses</span></h1><p class="muted mt-2">Centang izin per modul untuk setiap peran. Perubahan langsung berlaku dan tercatat di audit log.</p></div>
    <div class="grid gap-6 lg:grid-cols-2 2xl:grid-cols-3">
        @foreach ($roles as $role)
            <form method="POST" action="{{ route('admin.roles.update', $role) }}" class="card card-body">@csrf @method('PUT')
                <div class="flex items-center justify-between"><h2 class="card-title">{{ $role->name }}</h2><span class="badge-gray">{{ $role->users_count }} pengguna</span></div>
                <div class="mt-3 space-y-2">
                    @foreach ($permissions as $p)
                        <label class="flex items-start gap-2 text-sm">
                            <input type="checkbox" name="permissions[]" value="{{ $p->name }}" class="mt-0.5 rounded text-leaf-700" @checked($role->permissions->contains('name', $p->name))>
                            <span><span class="font-medium">{{ $p->name }}</span><span class="block text-xs text-ink-600">{{ $deskripsi[$p->name] ?? '' }}</span></span>
                        </label>
                    @endforeach
                </div>
                <div class="mt-4 flex justify-between"><button class="btn-primary btn-sm"><x-icon name="save" class="w-4 h-4"/> Simpan izin</button></div>
            </form>
        @endforeach
        <form method="POST" action="{{ route('admin.roles.store') }}" class="card card-body border-dashed">@csrf
            <h2 class="card-title">Buat peran kustom</h2>
            <div class="mt-3"><label class="label">Nama peran</label><input name="name" class="input" placeholder="mis. asisten_praktikum" required></div>
            <div class="mt-3 space-y-2">
                @foreach ($permissions as $p)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="permissions[]" value="{{ $p->name }}" class="rounded text-leaf-700"> {{ $p->name }}</label>@endforeach
            </div>
            <div class="mt-4"><button class="btn-primary btn-sm"><x-icon name="plus" class="w-4 h-4"/> Buat peran</button></div>
        </form>
    </div>
    <div class="mt-6 flex flex-wrap gap-2">
        @foreach ($roles->whereNotIn('name', ['admin', 'nutrisionis', 'mahasiswa']) as $role)
            <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" onsubmit="return confirm('Hapus peran {{ $role->name }}?')">@csrf @method('DELETE')<button class="btn-secondary btn-sm text-rose-600"><x-icon name="trash" class="w-4 h-4"/> Hapus peran {{ $role->name }}</button></form>
        @endforeach
    </div>
</x-app-layout>
