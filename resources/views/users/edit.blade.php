@extends('layouts.app')

@section('title', 'Edit Akses Pengguna')

@section('content')
<div class="max-w-full mx-auto">
    <x-card>
        <x-slot name="title">Edit Akses: {{ $user->name }}</x-slot>
        <x-slot name="subtitle">
            Username, email, dan password dikelola di <code>db_user</code> (sistem-user).
        </x-slot>
        <x-slot name="actions">
            <a href="{{ route('users.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50 transition-colors">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </x-slot>

        <dl class="grid grid-cols-1 md:grid-cols-3 gap-3 text-sm mb-4 pb-4 border-b border-gray-100">
            <div>
                <dt class="text-[11px] uppercase font-semibold text-gray-400">Username</dt>
                <dd class="font-mono">{{ $user->username }}</dd>
            </div>
            <div>
                <dt class="text-[11px] uppercase font-semibold text-gray-400">Email</dt>
                <dd>{{ $user->email }}</dd>
            </div>
            <div>
                <dt class="text-[11px] uppercase font-semibold text-gray-400">NIP</dt>
                <dd>{{ $user->nik ?: '—' }}</dd>
            </div>
        </dl>

        <form action="{{ route('users.update', $user) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <x-searchable-select
                        name="db_user_id"
                        label="Pengguna db_user"
                        :options="$directoryOptions"
                        :selected="old('db_user_id', $user->db_user_id)"
                        placeholder="Cari nama / username pengguna..."
                    />
                    <p class="text-[11px] text-gray-500 -mt-2 mb-3">
                        Biarkan apa adanya bila tidak ingin memindahkan tautan akun.
                    </p>
                </div>

                <x-searchable-select
                    name="role_id"
                    label="Role"
                    :options="$roles->map(fn ($r) => ['value' => $r->id, 'label' => $r->display_name])"
                    :selected="old('role_id', $user->role_id)"
                    placeholder="Pilih Role..."
                    :required="true"
                />

                <div class="mb-3">
                    <label class="block text-sm font-semibold text-sp-navy mb-1">Status Akun</label>
                    <label class="inline-flex items-center gap-2 text-sm">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))
                               class="rounded border-gray-300 text-sp-primary focus:ring-sp-primary/30">
                        Aktif (boleh login)
                    </label>
                </div>

                <div class="md:col-span-2 flex justify-end gap-2 pt-2">
                    <a href="{{ route('users.index') }}" class="inline-flex items-center px-4 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50 transition-colors">
                        Batal
                    </a>
                    <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark transition-colors">
                        <i class="bi bi-check-lg"></i> Perbarui Akses
                    </button>
                </div>
            </div>
        </form>
    </x-card>
</div>
@endsection
