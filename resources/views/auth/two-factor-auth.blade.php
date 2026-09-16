@extends('layouts.app')

@section('content')
<div class="container">
    <h2>Two-Factor Authentication</h2>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if ($user->hasEnabledTwoFactorAuthentication())
        <p><strong>Two-factor authentication is enabled.</strong></p>

        @if (session('recovery_codes'))
            <p>Store these recovery codes somewhere safe. Each code can be used once if you lose access to your authenticator.</p>
            <ul class="font-monospace">
                @foreach (session('recovery_codes') as $code)
                    <li>{{ $code }}</li>
                @endforeach
            </ul>
        @endif

        <form action="{{ route('vault-two-factor.disable') }}" method="POST">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger">Disable 2FA</button>
        </form>
    @elseif ($user->two_factor_secret)
        <p>Scan this code with your authenticator app, then enter the generated code to finish enabling 2FA.</p>
        <div class="mb-3">{!! $user->twoFactorQrCodeSvg() !!}</div>
        <form action="{{ route('vault-two-factor.confirm') }}" method="POST">
            @csrf
            <label for="code" class="form-label">Authentication code</label>
            <input type="text" id="code" name="code" class="form-control" inputmode="numeric" pattern="[0-9]{6,8}" autocomplete="one-time-code" required>
            @error('code')<div class="text-danger">{{ $message }}</div>@enderror
            <button type="submit" class="btn btn-primary mt-3">Confirm and enable 2FA</button>
        </form>
    @else
        <p>Protect your vault with an authenticator app.</p>
        <form action="{{ route('vault-two-factor.enable') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-primary">Set up 2FA</button>
        </form>
    @endif
</div>
@endsection
