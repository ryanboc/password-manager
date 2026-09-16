@extends('layouts.app')

@section('content')
<div class="container">
    <h2>Edit Password</h2>
    <form action="{{ route('passwords.update', $password->id) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="form-group">
            <label>Site Name:</label>
            <input type="text" name="site_name" class="form-control" value="{{ old('site_name', $password->site_name) }}" autocomplete="off" required>
        </div>

        <div class="form-group">
            <label>Username:</label>
            <input type="text" name="username" class="form-control" value="{{ old('username', $password->username) }}" autocomplete="username" required>
        </div>

        <div class="form-group">
            <label>New Password (leave blank to keep the existing password):</label>
            <input type="password" name="password" class="form-control" autocomplete="new-password">
        </div>

        <button type="submit" class="btn btn-primary mt-3">Update Password</button>
        <a href="{{ route('passwords.index') }}" class="btn btn-secondary mt-3">Cancel</a>
    </form>
</div>
@endsection
