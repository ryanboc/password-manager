@extends('layouts.app')

@section('content')
<div class="container">
    <h2>Password Details</h2>
    <div class="card">
        <div class="card-body">
            <p><strong>Site Name:</strong> {{ $password->site_name }}</p>
            <p><strong>Username:</strong> {{ $password->username }}</p>
            <p><strong>Password:</strong> ••••••••</p>
        </div>
    </div>

    <a href="{{ route('passwords.index') }}" class="btn btn-primary mt-3">Back</a>
</div>

@endsection
