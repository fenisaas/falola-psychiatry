<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Media Library Unavailable</title>
    @fonts
    @vite('resources/css/admin.css')
</head>
<body class="grid min-h-screen place-items-center bg-admin-workspace p-5 font-sans text-admin-ink">
    <main class="admin-card w-full max-w-md">
        <h1 class="font-serif text-3xl text-admin-deep">Media Library is temporarily unavailable</h1>
        <p class="my-4 text-sm leading-6 text-admin-muted">Try again shortly. If the issue continues, contact your website administrator.</p>
        <x-admin.button :href="route('admin.media.index')">Try Again</x-admin.button>
    </main>
</body>
</html>
