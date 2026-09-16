@extends('layouts.app')

@section('content')
<div class="container">
    <h2>Add New Password</h2>
    <form action="{{ route('passwords.store') }}" method="POST">
        @csrf
        <div class="form-group">
            <label>Site Name:</label>
            <input type="text" name="site_name" class="form-control" value="{{ old('site_name') }}" autocomplete="off" required>
        </div>

        <div class="form-group">
            <label>Username:</label>
            <input type="text" name="username" class="form-control" value="{{ old('username') }}" autocomplete="username" required>
        </div>

        <div class="form-group">
            <label>Password:</label>
            <input type="password" name="password" class="form-control" autocomplete="new-password" required>
        </div>

        <button type="submit" class="btn btn-primary mt-3">Save Password</button>
        <a href="{{ route('passwords.index') }}" class="btn btn-secondary mt-3">Cancel</a>
    </form>
</div>

@endsection
