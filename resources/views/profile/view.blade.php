@extends('layouts.app')

@section('title', 'Profil Saya')

@section('content')
<div class="max-w-full mx-auto space-y-4">
    @if($user->must_change_password)
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            <i class="bi bi-exclamation-triangle"></i>
            Akun Anda wajib mengganti password sebelum menggunakan sistem.
        </div>
    @endif

    <x-card>
        <x-slot name="title">Profil Saya</x-slot>
        <x-slot name="subtitle">Informasi akun yang sedang digunakan</x-slot>

        <dl class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div>
                <dt class="text-[11px] font-semibold uppercase text-gray-400">Nama Lengkap</dt>
                <dd class="font-semibold text-sp-navy">{{ $user->name }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-semibold uppercase text-gray-400">NIK</dt>
                <dd>{{ $user->nik ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-semibold uppercase text-gray-400">Username</dt>
                <dd class="font-mono">{{ $user->username }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-semibold uppercase text-gray-400">Email</dt>
                <dd>{{ $user->email }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-semibold uppercase text-gray-400">Role</dt>
                <dd>
                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-sp-primary/10 text-sp-primary">
                        {{ $user->role?->display_name ?: 'Tanpa role' }}
                    </span>
                </dd>
            </div>
                          <div>
                <dt class="text-[11px] font-semibold uppercase text-gray-400">Unit Organisasi</dt>
                <dd>{{ $user->organizationUnit?->name ?: ($directoryUnitName ?? '-') }}</dd>
              </div>
            <div>
                <dt class="text-[11px] font-semibold uppercase text-gray-400">Login Terakhir</dt>
                <dd>{{ $user->last_login_at?->format('d/m/Y H:i') ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-semibold uppercase text-gray-400">Bergabung Sejak</dt>
                <dd>{{ $user->created_at?->format('d/m/Y') ?: '—' }}</dd>
            </div>
        </dl>
    </x-card>

    <x-card>
        <x-slot name="title">Ubah Password</x-slot>
        <x-slot name="subtitle">Gunakan minimal 8 karakter dan kombinasi yang sulit ditebak</x-slot>

        <form action="{{ route('profile.password.update') }}" method="POST" class="max-w-xl">
            @csrf
            @method('PUT')

            <x-input name="current_password" label="Password Saat Ini" type="password" :required="true" />
            <x-input name="password" label="Password Baru" type="password" :required="true" />
            <x-input name="password_confirmation" label="Konfirmasi Password Baru" type="password" :required="true" />

            <div class="flex justify-end pt-2">
                <button class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                    <i class="bi bi-shield-lock"></i> Simpan Password
                </button>
            </div>
        </form>
    </x-card>
</div>
@endsection
