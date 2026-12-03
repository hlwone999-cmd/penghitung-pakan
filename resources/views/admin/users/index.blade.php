<x-app-layout title="Pengguna">
    <div class="mb-6"><h1 class="page-title">Manajemen <span class="page-title-accent">pengguna</span></h1><p class="muted mt-2">Atur peran pengguna: admin, nutrisionis, mahasiswa, atau peran kustom.</p></div>
    <div class="grid gap-6 xl:grid-cols-3">
        <div class="xl:col-span-2 space-y-3">
            <form><input type="search" name="q" value="{{ request('q') }}" class="input bg-white sm:w-72" placeholder="Cari nama / email…"></form>
            <div class="card overflow-x-auto">
                <table class="table-std table-cards">
                    <thead><tr><th>Pengguna</th><th>Peran</th><th class="num">Formulasi</th><th>Terdaftar</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($users as $u)
                        <tr x-data="{ e: false }">
                            <td class="cell-main"><div class="font-medium">{{ $u->name }}</div><div class="text-xs text-ink-600">{{ $u->email }}</div>
                                <form x-show="e" x-cloak method="POST" action="{{ route('admin.users.update', $u) }}" class="mt-2 grid gap-2 sm:grid-cols-2">@csrf @method('PUT')
                                    <input name="name" class="input-sm" value="{{ $u->name }}" required><input name="email" type="email" class="input-sm" value="{{ $u->email }}" required>
                                    <select name="role" class="input-sm">@foreach ($roles as $r)<option value="{{ $r->name }}" @selected($u->hasRole($r->name))>{{ $r->name }}</option>@endforeach</select>
                                    <input name="password" type="password" class="input-sm" placeholder="Password baru (opsional)" autocomplete="new-password">
                                    <div class="sm:col-span-2 flex gap-2"><button class="btn-primary btn-sm">Simpan</button><button type="button" class="btn-secondary btn-sm" @click="e=false">Batal</button></div>
                                </form></td>
                            <td data-label="Peran">@foreach ($u->roles as $r)<span class="badge-green">{{ $r->name }}</span>@endforeach</td>
                            <td class="num" data-label="Formulasi">{{ $u->formulasi_count }}</td>
                            <td class="text-xs" data-label="Terdaftar">{{ $u->created_at?->format('d/m/Y') }}</td>
                            <td class="whitespace-nowrap max-sm:!justify-end max-sm:gap-4 max-sm:pt-2"><button class="link text-sm" @click="e=!e">Edit</button>
                                @if ($u->id !== auth()->id())<form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="inline" onsubmit="return confirm('Hapus pengguna beserta formulasinya?')">@csrf @method('DELETE')<button class="ml-2 text-sm text-rose-600 hover:underline">Hapus</button></form>@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $users->links() }}
        </div>
        <form method="POST" action="{{ route('admin.users.store') }}" class="card card-body space-y-3 h-fit">@csrf
            <h2 class="card-title">Tambah pengguna</h2>
            <div><label class="label">Nama</label><input name="name" class="input" required value="{{ old('name') }}"></div>
            <div><label class="label">Email</label><input name="email" type="email" class="input" required value="{{ old('email') }}"></div>
            <div><label class="label">Password</label><input name="password" type="password" class="input" required autocomplete="new-password"></div>
            <div><label class="label">Peran</label><select name="role" class="input">@foreach ($roles as $r)<option value="{{ $r->name }}">{{ $r->name }}</option>@endforeach</select></div>
            <button class="btn-primary w-full"><x-icon name="plus" class="w-4 h-4"/> Tambah</button>
        </form>
    </div>
</x-app-layout>
