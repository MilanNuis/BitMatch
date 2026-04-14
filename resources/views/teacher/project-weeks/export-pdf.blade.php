<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <title>BitMatch - Groepjes export</title>
    <style>
        @page { margin: 26px; }
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #171717;
            font-size: 12px;
            line-height: 1.45;
        }
        .brand {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 4px;
        }
        .title {
            font-size: 16px;
            font-weight: 700;
            margin: 0;
        }
        .meta {
            margin-top: 2px;
            color: #555;
            font-size: 11px;
        }
        .assignment-block {
            margin-top: 18px;
            page-break-inside: avoid;
        }
        .assignment-title {
            font-size: 14px;
            font-weight: 700;
            border-bottom: 1px solid #d9d9d9;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }
        .group-card {
            border: 1px solid #d9d9d9;
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 10px;
            page-break-inside: avoid;
        }
        .group-name {
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 6px;
        }
        .group-meta {
            color: #555;
            font-size: 11px;
            margin-bottom: 8px;
        }
        .member-list {
            margin: 0;
            padding-left: 18px;
        }
        .member-list li {
            margin-bottom: 3px;
        }
        .empty {
            color: #777;
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="brand">BitMatch</div>
    <h1 class="title">Groepjes per opdracht - {{ $projectWeek->name }}</h1>
    <p class="meta">Geexporteerd op {{ $exportedAt->format('d-m-Y H:i') }}</p>

    @foreach ($assignmentGroups as $entry)
        @php
            /** @var \App\Models\ProjectAssignment $assignment */
            $assignment = $entry['assignment'];
            /** @var \Illuminate\Support\Collection<int, \App\Models\ProjectWeekDraftGroup> $groups */
            $groups = $entry['groups'];
        @endphp
        <section class="assignment-block">
            <div class="assignment-title">{{ $assignment->name }}</div>

            @if ($groups->isEmpty())
                <p class="empty">Nog geen groepen voor deze opdracht.</p>
            @else
                @foreach ($groups as $group)
                    <div class="group-card">
                        <div class="group-name">{{ $group->name }}</div>
                        <div class="group-meta">
                            {{ $group->members->count() }} student(en)
                            @if ($assignment->max_students)
                                / max {{ $assignment->max_students }}
                            @endif
                        </div>

                        @if ($group->members->isEmpty())
                            <p class="empty">Nog geen studenten ingedeeld.</p>
                        @else
                            <ol class="member-list">
                                @foreach ($group->members as $member)
                                    <li>
                                        {{ $member->user?->name ?? 'Onbekend' }}
                                        ({{ $member->user?->email ?? 'geen e-mail' }})
                                        - {{ $member->user?->developer_type ?? 'onbekend' }}
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </div>
                @endforeach
            @endif
        </section>
    @endforeach

    @if ($unassignedGroups->isNotEmpty())
        <section class="assignment-block">
            <div class="assignment-title">Nog niet ingedeeld</div>
            @foreach ($unassignedGroups as $group)
                <div class="group-card">
                    <div class="group-name">{{ $group->name }}</div>
                    <div class="group-meta">{{ $group->members->count() }} student(en)</div>
                    @if ($group->members->isEmpty())
                        <p class="empty">Geen studenten in deze groep.</p>
                    @else
                        <ol class="member-list">
                            @foreach ($group->members as $member)
                                <li>
                                    {{ $member->user?->name ?? 'Onbekend' }}
                                    ({{ $member->user?->email ?? 'geen e-mail' }})
                                    - {{ $member->user?->developer_type ?? 'onbekend' }}
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            @endforeach
        </section>
    @endif
</body>
</html>
