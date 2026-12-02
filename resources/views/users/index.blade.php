@extends('layouts.app')

@section('title', 'Manajemen Petugas')
@section('page-title', 'Manajemen Petugas')
@section('page-subtitle', 'Kelola akses dan penempatan petugas kesehatan lingkungan')

@section('content')
<div class="space-y-6 fade-in" x-data="{ showCreateModal: {{ $errors->any() ? 'true' : 'false' }} }" @keydown.escape.window="showCreateModal = false">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm text-gray-500">{{ $users->total() }} akun terdaftar dalam sistem</p>
        </div>
        <button type="button" @click="showCreateModal = true" class="btn-primary">
            <i class="fas fa-user-plus"></i> Tambah Akun
        </button>
    </div>

    <form method="GET" action="{{ route('users.index') }}" class="card flex flex-col gap-3 p-4 lg:flex-row lg:items-center">
        <div class="relative flex-1">
            <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400" aria-hidden="true"></i>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama, ID, atau username..." maxlength="100" data-search-safe title="Gunakan huruf, angka, spasi, dan tanda hubung (-) saja" class="filter-search-input form-input w-full pr-4 text-sm" aria-label="Cari akun petugas">
        </div>
        <select name="role" class="form-input lg:w-45"><option value="">Semua jenis akun</option><option value="petugas" @selected(in_array(request('role'), ['petugas', 'sanitarian'], true))>Petugas</option><option value="admin" @selected(request('role') === 'admin')>Admin</option></select>
        <select name="status" class="form-input lg:w-35"><option value="">Semua status</option><option value="active" @selected(request('status') === 'active')>Aktif</option><option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option></select>
        <select name="per_page" class="form-input lg:w-20"><option value="10" @selected(request('per_page', '10') === '10')>10 data</option><option value="25" @selected(request('per_page') === '25')>25 data</option><option value="50" @selected(request('per_page') === '50')>50 data</option></select>
        <button class="btn-primary justify-center" type="submit"><i class="fas fa-filter"></i> Terapkan</button>
        @if(request()->hasAny(['q', 'role', 'status', 'per_page']))
            <a href="{{ route('users.index') }}" class="btn-secondary justify-center">Reset</a>
        @endif
        <a href="{{ route('users.export', request()->query()) }}" class="btn-secondary justify-center"><i class="fas fa-file-export"></i> Ekspor CSV</a>
    </form>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="card p-4 text-center">
            <p class="text-2xl font-bold text-gray-800">{{ count($users) }}</p>
            <p class="mt-1 text-xs font-medium text-gray-400">Total Akun</p>
        </div>
        <div class="card border-t-2 border-green-400 p-4 text-center">
            <p class="text-2xl font-bold text-green-500">{{ $users->where('is_active', true)->count() }}</p>
            <p class="mt-1 text-xs font-medium text-gray-400">Akun Aktif</p>
        </div>
        <div class="card border-t-2 border-blue-500 p-4 text-center">
            <p class="text-2xl font-bold text-blue-500">{{ $users->where('is_active', false)->count() }}</p>
            <p class="mt-1 text-xs font-medium text-gray-400">Akun Nonaktif</p>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="border-b border-gray-100 px-5 py-4"><h3 class="font-bold text-gray-800">Daftar Akun</h3></div>
        <div class="overflow-x-auto px-4 pb-3">
            <table class="data-table mx-auto w-full min-w-[1100px]">
                <thead><tr><th class="min-w-[250px] px-6 py-4">Akun</th><th class="px-6 py-4">Kontak</th><th class="px-6 py-4">Wilayah Kerja</th><th class="px-6 py-4">Peran</th><th class="px-6 py-4">Status</th><th class="min-w-[250px] px-6 py-4 text-right">Aksi</th></tr></thead>
                <tbody>
                    @foreach($users as $user)
                    <tr>
                        <td class="px-6 py-5">
                            <div class="flex items-center gap-4">
                                @if($user->foto)
                                    <img src="{{ $user->foto_url }}" alt="Foto {{ $user->nama_lengkap }}" class="h-10 w-10 shrink-0 rounded-xl object-cover">
                                @else
                                    <div class="medical-gradient flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-sm font-bold text-white">{{ strtoupper(substr($user->nama_lengkap, 0, 1)) }}</div>
                                @endif
                                <div class="min-w-0">
                                    <p class="font-semibold leading-6 text-gray-800">{{ $user->nama_lengkap }}</p>
                                    <p class="text-xs leading-5 text-gray-400">ID Akun: {{ $user->id_user }}</p>
                                    <p class="text-xs leading-5 text-gray-400">{{ $user->username }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-5"><p>{{ $user->no_telepon ?: 'No. HP belum diisi' }}</p><p class="text-xs text-gray-400">{{ $user->email ?: 'Email belum diisi' }}</p></td>
                        <td class="px-6 py-5">{{ $user->wilayah_kerja ?: 'Belum ditempatkan' }}</td>
                        <td class="whitespace-nowrap px-6 py-5"><span class="badge {{ $user->hasRole('admin') ? 'badge-rejected' : 'badge-assigned' }}">{{ implode(' + ', array_map(fn ($role) => ucfirst($role), $user->roles())) }}</span></td>
                        <td class="whitespace-nowrap px-6 py-5"><span class="badge {{ $user->is_active ? 'badge-resolved' : 'bg-gray-100 text-gray-500' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="px-6 py-5 text-right"><div class="flex justify-end gap-2"><a href="{{ route('users.show', $user) }}" class="btn-secondary btn-sm" title="Lihat"><i class="fas fa-eye"></i></a><a href="{{ route('users.edit', $user) }}" class="btn-secondary btn-sm" title="Edit"><i class="fas fa-pen"></i></a><form action="{{ route('users.reset-password', $user) }}" method="POST" onsubmit="return confirm('Buat kata sandi sementara acak untuk akun ini?')">@csrf<button class="btn-secondary btn-sm text-amber-600" type="submit" title="Reset Password"><i class="fas fa-key"></i></button></form><form action="{{ route('users.destroy', $user) }}" method="POST" onsubmit="return confirm('Hapus akun ini secara permanen?')">@csrf @method('DELETE')<button class="btn-secondary btn-sm text-red-600" type="submit" title="Hapus permanen"><i class="fas fa-trash"></i></button></form></div></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="border-t border-gray-100 px-6 py-4">
                @include('partials.pagination-circles', ['paginator' => $users])
            </div>
        </div>
    </div>

    <template x-teleport="body">
        <div x-show="showCreateModal" x-transition
             class="fixed inset-0 z-[60] flex items-center justify-center bg-gray-950/70 p-4"
             @click.self="showCreateModal = false" role="dialog" aria-modal="true" aria-labelledby="create-user-title">
            <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl">
                <div class="mb-5 flex items-center justify-between">
                    <div>
                        <h2 id="create-user-title" class="text-lg font-bold text-gray-800">Tambah Akun</h2>
                        <p class="mt-1 text-sm text-gray-500">Buat akun petugas atau admin</p>
                    </div>
                    <button type="button" @click="showCreateModal = false" class="text-gray-400 transition hover:text-red-500" aria-label="Tutup popup">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                @include('users.form', ['formAction' => route('users.store'), 'formMethod' => 'POST', 'user' => null, 'isModal' => true])
            </div>
        </div>
    </template>
</div>
@endsection
