<x-auth-layout>
    <x-slot:title>Register</x-slot:title>
    <div class="bg-white p-8 rounded-2xl shadow-md w-full max-w-md">
        <h1 class="text-3xl font-bold text-center mb-6">MyGram</h1>

        <form method="POST" action="/auth/register">
            @csrf

            <input type="text" name="full_name" placeholder="Full Name"
                class="w-full border rounded-lg px-4 py-2  focus:outline-none focus:ring-1 @error('full_name') border-red-600 focus:ring-red-600 @else focus:ring-black @enderror"
                value="{{ old('full_name') }}">
            @error('full_name')
                <p class="text-red-600 text-sm">{{ $message }}</p>
            @enderror

            <input type="text" name="username" placeholder="Username"
                class="w-full border rounded-lg px-4 py-2 mt-4 focus:outline-none focus:ring-1 @error('username') border-red-600 focus:ring-red-600 @else focus:ring-black @enderror"
                value="{{ old('username') }}">
            @error('username')
                <p class="text-red-600 text-sm">{{ $message }}</p>
            @enderror

            <input type="password" name="password" placeholder="Password"
                class="w-full border rounded-lg px-4 py-2 mt-4 focus:outline-none focus:ring-1 @error('password') border-red-600 focus:ring-red-600 @else focus:ring-black @enderror"
                value="{{ old('password') }}">
            @error('password')
                <p class="text-red-600 text-sm">{{ $message }}</p>
            @enderror

            <input type="password" name="password_confirmation" placeholder="Confirm Password"
                class="w-full border rounded-lg px-4 py-2 mt-4 focus:outline-none focus:ring-1 @error('password_confirmation') border-red-600 focus:ring-red-600 @else focus:ring-black @enderror @if (session()->has('notmatch')) border-red-600 focus:ring-red-600 @endif"
                value="{{ old('password_confirmation') }}">
            @error('password_confirmation')
                <p class="text-red-600 text-sm">{{ $message }}</p>
            @enderror
            @if (session()->has('notmatch'))
                <p class="text-red-600 text-sm">{{ session('notmatch') }}</p>
            @endif

            <button type="submit" class="w-full bg-black text-white py-2 mt-4 rounded-lg hover:bg-gray-800 transition">
                Register
            </button>
        </form>

        <p class="text-center text-sm mt-4">
            Already have an account?
            <a href="/auth/login" class="text-blue-500">Login</a>
        </p>
    </div>
</x-auth-layout>
