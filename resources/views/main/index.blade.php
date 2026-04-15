<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Home</title>
    @vite('resources/css/app.css')
</head>

<body>
    <h1 class="text-center">Welcome</h1>
    {{-- @if (session('success'))
        <p>{{ session('success') }}</p>
    @endif
    <form action="/upload" method="POST" enctype="multipart/form-data">
        @csrf
        <label>
            Files
        </label>
        <input type="file" name="gambar">
        <button type="submit">Send</button>
    </form>
    @foreach ($images as $image)
        <img src="/storage/{{ $image->storage_path }}">
    @endforeach --}}
</body>

</html>
