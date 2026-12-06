@extends('layouts.app')

@section('title', 'Tambah Jenis Perangkat')

@section('content')
    @include('device-types.form', ['deviceType' => new \App\Models\DeviceType(['is_active' => true])])
@endsection
