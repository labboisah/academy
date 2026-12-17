<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $announcement->title }}</title>
</head>
<body>
    <main>
        <h1>{{ $announcement->title }}</h1>
        @if ($announcement->message_format === 'html')
            <div>{!! $announcement->body !!}</div>
        @else
            <p>{{ $announcement->body }}</p>
        @endif
        @if ($announcement->attachments->isNotEmpty())
            <h2>Attachments</h2>
            <ul>
                @foreach ($announcement->attachments as $attachment)
                    <li>{{ $attachment->original_name }}</li>
                @endforeach
            </ul>
        @endif
        <p>{{ config('app.name') }}</p>
    </main>
</body>
</html>
