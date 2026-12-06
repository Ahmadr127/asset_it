@extends('layouts.app')

@section('title', 'Tambah Lokasi')

@section('content')
    @include('locations.form', ['location' => new \App\Models\Location()])
@endsection
