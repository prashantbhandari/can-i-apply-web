@php
    $contact = $sections['contact'];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $displayTitle }}</title>
    <style>
        @page {
            margin: 0.5in;
            size: a4;
        }

        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9.5pt;
            line-height: 1.3;
            color: #000;
            background: #fff;
        }

        h1 {
            font-size: 16pt;
            margin: 0 0 2pt;
        }

        .title {
            font-size: 10pt;
            font-style: italic;
            margin: 0 0 4pt;
        }

        .contact-line {
            font-size: 8.5pt;
            margin: 0 0 10pt;
        }

        h2 {
            font-size: 11pt;
            text-transform: uppercase;
            letter-spacing: 0.5pt;
            border-bottom: 1pt solid #000;
            margin: 10pt 0 4pt;
            padding-bottom: 1pt;
        }

        .entry-heading {
            font-weight: bold;
            margin: 6pt 0 1pt;
        }

        .entry-heading:first-child {
            margin-top: 0;
        }

        p {
            margin: 0 0 4pt;
        }

        ul {
            margin: 0 0 4pt;
            padding-left: 13pt;
        }

        li {
            margin: 0 0 1pt;
        }
    </style>
</head>
<body>
    @if ($contact['name'])
        <h1>{{ $contact['name'] }}</h1>
    @endif
    @if ($contact['title'])
        <p class="title">{{ $contact['title'] }}</p>
    @endif
    @if ($contact['contactLine'])
        <p class="contact-line">{{ $contact['contactLine'] }}</p>
    @endif

    @foreach ($sections['sectionOrder'] as $token)
        @switch(true)
            @case($token === 'summary' && $sections['summary'] !== null)
                <h2>Summary</h2>
                <p>{{ $sections['summary'] }}</p>
                @break

            @case($token === 'experience' && $sections['experience'] !== [])
                <h2>Experience</h2>
                @foreach ($sections['experience'] as $role)
                    <p class="entry-heading">{{ $role['heading'] }}</p>
                    @if ($role['bullets'] !== [])
                        <ul>
                            @foreach ($role['bullets'] as $bullet)
                                <li>{{ $bullet }}</li>
                            @endforeach
                        </ul>
                    @endif
                @endforeach
                @break

            @case($token === 'education' && $sections['education'] !== [])
                <h2>Education</h2>
                @foreach ($sections['education'] as $entry)
                    <p class="entry-heading">{{ $entry['heading'] }}</p>
                    @if ($entry['details'] !== [])
                        <ul>
                            @foreach ($entry['details'] as $detail)
                                <li>{{ $detail }}</li>
                            @endforeach
                        </ul>
                    @endif
                @endforeach
                @break

            @case($token === 'skills' && $sections['skills'] !== [])
                <h2>Skills</h2>
                @foreach ($sections['skills'] as $group)
                    <p>
                        @if ($group['category'])
                            <strong>{{ $group['category'] }}:</strong>
                        @endif
                        {{ implode(', ', $group['items']) }}
                    </p>
                @endforeach
                @break

            @default
                @foreach ($sections['otherSections'] as $entry)
                    @continue($entry['heading'] !== $token)
                    <h2>{{ $entry['heading'] }}</h2>
                    <ul>
                        @foreach ($entry['items'] as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                @endforeach
        @endswitch
    @endforeach
</body>
</html>
