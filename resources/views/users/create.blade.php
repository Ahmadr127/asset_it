@extends('layouts.app')

@section('title', 'Tambah Akses Pengguna')

@section('content')
<div class="max-w-full mx-auto">
    <x-card>
        <x-slot name="title">Beri Akses Aplikasi</x-slot>
        <x-slot name="subtitle">
            Pilih pengguna dari <code>db_user</code>, lalu tentukan role-nya. Username &amp; password tetap dikelola di sistem-user.
        </x-slot>
        <x-slot name="actions">
            <a href="{{ route('users.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50 transition-colors">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </x-slot>

        @if(count($directoryOptions) === 0)
            <div class="mb-3 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                <i class="bi bi-exclamation-triangle"></i>
                Semua pengguna <code>db_user</code> sudah memiliki akses, atau koneksi <code>db_user</code> tidak tersedia.
            </div>
        @endif

        <form action="{{ route('users.store') }}" method="POST">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <x-searchable-select
                        name="db_user_id"
                        label="Pengguna db_user"
                        :options="$directoryOptions"
                        :selected="old('db_user_id')"
                        placeholder="Cari nama / username pengguna..."
                        :required="true"
                    />
                </div>

                <x-searchable-select
                    name="role_id"
                    label="Role"
                    :options="$roles->map(fn ($r) => ['value' => $r->id, 'label' => $r->display_name])"
                    :selected="old('role_id')"
                    placeholder="Pilih Role..."
                    :required="true"
                />

                <div class="mb-3">
                    <label class="block text-sm font-semibold text-sp-navy mb-1">Status Akun</label>
                    <label class="inline-flex items-center gap-2 text-sm">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))
                               class="rounded border-gray-300 text-sp-primary focus:ring-sp-primary/30">
                        Aktif (boleh login)
                    </label>
                </div>

                <div class="md:col-span-2 flex justify-end gap-2 pt-2">
                    <a href="{{ route('users.index') }}" class="inline-flex items-center px-4 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50 transition-colors">
                        Batal
                    </a>
                    <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark transition-colors">
                        <i class="bi bi-check-lg"></i> Simpan Akses
                    </button>
                </div>
            </div>
        </form>
    </x-card>
</div>
@endsection
