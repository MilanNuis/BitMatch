<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <title>BitMatch - Groepjes export</title>
    <style>
        @page { margin: 24px; }
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #171717;
            font-size: 12px;
            line-height: 1.5;
            background: #fff;
        }
        .brand {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 6px;
            letter-spacing: 0.2px;
        }
        .brand-bit {
            color: #f4c400;
        }
        .brand-match {
            color: #000000;
        }
        .header {
            border: 1px solid #e5e5e5;
            border-radius: 10px;
            padding: 12px 14px;
            background: #fafafa;
        }
        .title {
            font-size: 17px;
            font-weight: 700;
            margin: 0;
        }
        .meta {
            margin-top: 4px;
            color: #555;
            font-size: 11px;
        }
        .assignment-block {
            margin-top: 16px;
        }
        .assignment-title {
            font-size: 15px;
            font-weight: 700;
            border-left: 4px solid #f4c400;
            padding: 6px 10px;
            margin-bottom: 8px;
            background: #fff9dc;
        }
        .assignment-details {
            border: 1px solid #ececec;
            border-radius: 8px;
            padding: 8px 10px;
            margin-bottom: 10px;
            background: #ffffff;
        }
        .detail-label {
            font-weight: 700;
            color: #171717;
        }
        .detail-line {
            margin: 0 0 4px 0;
            color: #3b3b3b;
        }
        .group-card {
            border: 1px solid #dcdcdc;
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 10px;
            page-break-inside: avoid;
            background: #fff;
        }
        .group-name {
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 2px;
        }
        .group-meta {
            color: #555;
            font-size: 11px;
            margin-bottom: 7px;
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
    <div class="header">
        <div class="brand"><span class="brand-bit">Bit</span><span class="brand-match">Match</span></div>
        <h1 class="title">Groepjes per opdracht - {{ $projectWeek->name }}</h1>
        <p class="meta">Geexporteerd op {{ $exportedAt->format('d-m-Y H:i') }}</p>
    </div>

    @foreach ($assignmentGroups as $entry)
        @php
            /** @var \App\Models\ProjectAssignment $assignment */
            $assignment = $entry['assignment'];
            /** @var \Illuminate\Support\Collection<int, \App\Models\ProjectWeekDraftGroup> $groups */
            $groups = $entry['groups'];
        @endphp
        <section class="assignment-block">
            <div class="assignment-title">{{ $assignment->name }}</div>
            <div class="assignment-details">
                <p class="detail-line">
                    <span class="detail-label">Omschrijving:</span>
                    {{ $assignment->description ?: 'Geen omschrijving toegevoegd.' }}
                </p>
                <p class="detail-line">
                    <span class="detail-label">Contactpersoon:</span>
                    {{ $assignment->contact_person ?: 'Niet ingevuld' }}
                </p>
                <p class="detail-line">
                    <span class="detail-label">Max studenten per groep:</span>
                    {{ $assignment->max_students ?: 'Onbekend' }}
                </p>
            </div>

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
