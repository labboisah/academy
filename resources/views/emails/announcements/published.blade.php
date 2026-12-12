<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $announcement->title }}</title>
</head>
<body>
    <main>
        <h1>{{ $announcement->title }}</h1>
        <p>{{ $announcement->body }}</p>
        <p>{{ config('app.name') }}</p>
    </main>
</body>
</html>
