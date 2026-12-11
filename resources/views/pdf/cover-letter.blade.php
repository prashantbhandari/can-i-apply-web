<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $displayTitle }}</title>
    <style>
        @page {
            margin: 1in;
            size: a4;
        }

        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10.5pt;
            line-height: 1.5;
            color: #000;
            background: #fff;
        }

        p {
            margin: 0 0 10pt;
        }
    </style>
</head>
<body>
    @foreach ($paragraphs as $paragraph)
        <p>{!! nl2br(e($paragraph)) !!}</p>
    @endforeach
</body>
</html>
