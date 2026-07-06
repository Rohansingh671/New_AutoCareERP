<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Offline - {{ app_brand_name() }}</title>
    @php $brandPrimaryPalette = app_brand_primary_palette(); @endphp
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: @json($brandPrimaryPalette)
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="text-center p-8">
        <i class="fas fa-wifi-slash text-6xl text-primary-500 mb-4"></i>
        <h1 class="text-2xl font-bold text-gray-800 mb-2">You're Offline</h1>
        <p class="text-gray-600 mb-4">Please check your internet connection and try again.</p>
        <button onclick="window.location.reload()" class="bg-primary-500 text-white px-6 py-2 rounded-lg hover:bg-primary-600">
            Retry
        </button>
    </div>
</body>
</html>
