<x-layouts.guest title="Login">
    <div class="flex min-h-screen items-center justify-center bg-gradient-to-br from-slate-100 to-emerald-50 p-4">
        <div class="card w-full max-w-md p-8">
            <div class="mb-6 text-center">
                <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-brand-600 text-xl font-bold text-white">R</div>
                <h1 class="text-xl font-bold text-slate-900">Raffi POS</h1>
                <p class="mt-1 text-sm text-slate-500">Masuk untuk mengelola toko Anda</p>
            </div>

            @if($errors->any())
                <div class="mb-4 rounded-lg bg-red-50 px-4 py-2 text-sm text-red-700 border border-red-200">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="label" for="email">Email</label>
                    <input id="email" name="email" type="email" required
                           class="input" placeholder="nama@toko.com"
                           value="{{ old('email') }}">
                </div>
                <div>
                    <label class="label" for="password">Kata Sandi</label>
                    <input id="password" name="password" type="password" required
                           class="input" placeholder="••••••••">
                </div>
                <button type="submit" class="btn-primary w-full">Masuk</button>
            </form>

            <div class="mt-6 rounded-lg bg-slate-50 p-3 text-xs text-slate-500 border border-slate-200">
                <p class="font-medium text-slate-600">Akun demo (password123):</p>
                <p>Superadmin: super@raffi.test</p>
                <p>Admin: admin@raffi.test</p>
                <p>Kasir: kasir@raffi.test</p>
            </div>
        </div>
    </div>
</x-layouts.guest>
