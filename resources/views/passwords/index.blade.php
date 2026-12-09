@extends('layouts.app')

@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Your Saved Passwords</h2>
        <a href="{{ route('passwords.create') }}" class="btn btn-primary">Add New</a>
    </div>

    <div class="mb-3">
        <label for="password-search" class="visually-hidden">Search saved passwords</label>
        <input type="search" id="password-search" class="form-control"
               placeholder="Search by site name or username..." autocomplete="off">
    </div>

    <table class="table table-striped table-bordered" id="passwords-table">
        <thead>
            <tr>
                <th>Site Name</th>
                <th>Username</th>
                <th style="width: 200px;">Password</th>
                <th style="width: 100px;">Copy</th> 
                <th style="width: 150px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($passwords as $password)
            <tr class="password-row">
                <td>{{ $password->site_name }}</td>
                <td>{{ $password->username }}</td>
                <td>
                    <span class="password-mask fw-bold">••••••••</span>
                    <button class="btn btn-outline-secondary btn-sm ms-2 reveal-btn"
                            data-reveal-url="{{ route('passwords.reveal', $password->id) }}">
                        Show
                    </button>
                </td>
                <td>
                    <button class="btn btn-sm btn-primary w-100 copy-btn" data-reveal-url="{{ route('passwords.reveal', $password->id) }}">
                        Copy
                    </button>
                </td>
                <td>
                    <div class="btn-group w-100" role="group">
                        <a href="{{ route('passwords.edit', $password->id) }}" class="btn btn-warning btn-sm">Edit</a>
                        <form action="{{ route('passwords.destroy', $password->id) }}" method="POST" class="d-inline delete-form">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">Del</button>
                        </form>
                    </div>
                </td>
            </tr>
            @endforeach
            <tr id="no-results-row" class="d-none">
                <td colspan="5" class="text-center text-muted">No passwords match your search.</td>
            </tr>
        </tbody>
    </table>
</div>

@vite('resources/js/vault.js')
@endsection
