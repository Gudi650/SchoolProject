<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Thank You</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 flex items-center justify-center min-h-screen">
  <div class="bg-white shadow-lg rounded-xl p-10 max-w-md text-center">
    <!-- Icon -->
    <div class="flex justify-center mb-6">
      <svg class="w-20 h-20 text-green-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2l4-4m6 2a9 9 0 11-18 0a9 9 0 0118 0z"/>
      </svg>
    </div>

    <!-- Heading -->
    <h1 class="text-3xl font-bold text-gray-800 mb-4">Thank You!</h1>
    <p class="text-gray-600 mb-6">
      Your submission has been received successfully. We’ll get back to you shortly.
    </p>

    <!-- Button -->
    <a href="{{ route('showlogin') }}"
       class="inline-block bg-green-500 hover:bg-green-600 text-white font-semibold px-6 py-3 rounded-lg transition">
      Back to login
    </a>
  </div>
</body>
</html>