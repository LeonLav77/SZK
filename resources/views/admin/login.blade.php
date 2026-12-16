<x-admin-layout title="Prijava">
    <div class="card login">
        <img class="login-logo" src="{{ asset('images/logo-dark-text.png') }}" alt="" width="224" height="225">
        <h1>Zlatna karta</h1>
        <p class="muted">Prijava u administraciju</p>

        <form method="POST" action="{{ route('admin.login') }}">
            @csrf
            <x-field name="email" label="Email" type="email" required autofocus />
            <x-field name="password" label="Lozinka" type="password" required />
            <button class="btn primary">Prijavi se</button>
        </form>
    </div>
</x-admin-layout>
