<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Applications closed</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-6">
    <div class="bg-white rounded-xl shadow p-8 max-w-md text-center">
        <h1 class="text-2xl font-bold text-slate-900 mb-2">Applications are closed</h1>
        <p class="text-slate-600 mb-6">Student enrollment is not open right now.</p>
        <a href="{{ route('showlogin') }}" class="inline-block bg-indigo-600 text-white px-4 py-2 rounded-md">Back to login</a>
    </div>
</body>
</html>
