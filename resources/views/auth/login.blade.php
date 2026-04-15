<x-auth-layout>
    <x-slot:title>Login</x-slot:title>
    <div class="grid md:grid-cols-2 gap-8 items-center max-w-5xl w-full">
        <!-- Left Image (hidden on mobile) -->
        <div class="hidden md:block">
            <img src="/img/thumbnaillogin.jpg" alt="Preview" class="rounded-2xl shadow-lg">
        </div>

        <!-- Form -->
        <div
            class="bg-white p-8 rounded-2xl shadow-md @if (session()->has('failed')) border-1 border-red-600 @endif w-full max-w-md mx-auto">
            @if (session()->has('failed'))
                <h1 class="text-sm text-red-500 text-center font-semibold">{{ session('failed') }}</h1>
            @endif
            @if (session()->has('success'))
                <h1 class="text-sm text-green-500 text-center font-semibold">{{ session('success') }}</h1>
            @endif
            <h1 class="text-3xl font-bold text-center mb-6">MyGram</h1>

            <form method="POST" action="/auth/login">
                @csrf

                <input type="text" name="username" placeholder="Username"
                    class="w-full border rounded-lg px-4 py-2 focus:outline-none focus:ring-1  @error('username') border-red-600 focus:ring-red-600 @else focus:ring-black @enderror"
                    value="{{ old('username') }}">
                @error('username')
                    <p class="text-red-600 text-sm">{{ $message }}</p>
                @enderror
                <input type="password" name="password" placeholder="Password"
                    class="w-full border rounded-lg px-4 py-2 mt-4 focus:outline-none focus:ring-1 focus:ring-black"
                    value="{{ old('password') }}">

                <button type="submit"
                    class="w-full bg-black text-white py-2 rounded-lg hover:bg-gray-800 transition my-4">
                    Login
                </button>
            </form>

            <p class="text-center text-sm mt-4">
                Don't have an account?
                <a href="/auth/register" class="text-blue-500">Sign up</a>
            </p>
        </div>

    </div>
</x-auth-layout>
