<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Serif', serif; color: #14532d; }
        .sheet {
            width: 100%;
            height: 540px;
            border: 12px double #166534;
            padding: 36px 60px;
            text-align: center;
            position: relative;
            background: #f8fafc;
        }
        .kingdom { font-size: 13px; letter-spacing: 1px; color: #374151; }
        .university { font-size: 16px; font-weight: bold; margin-top: 4px; color: #166534; }
        .title {
            font-size: 38px;
            font-weight: bold;
            color: #166534;
            margin-top: 30px;
            letter-spacing: 3px;
        }
        .subtitle { font-size: 16px; color: #4b5563; margin-top: 8px; font-style: italic; }
        .body-text { font-size: 16px; margin-top: 28px; line-height: 1.9; color: #1f2937; }
        .name {
            font-size: 32px;
            font-weight: bold;
            color: #111827;
            margin: 12px 0;
            text-transform: uppercase;
        }
        .level { font-size: 22px; font-weight: bold; color: #166534; margin-top: 10px; }
        .mention { font-size: 16px; color: #374151; margin-top: 6px; }
        .footer {
            position: absolute;
            bottom: 55px;
            left: 90px;
            right: 90px;
            font-size: 12px;
            color: #4b5563;
        }
        .footer .col { display: inline-block; width: 32%; text-align: center; }
        .ref { position: absolute; top: 18px; right: 36px; font-size: 10px; color: #9ca3af; }
    </style>
</head>
<body>
    <div class="sheet">
        <div class="ref">Réf : {{ $diploma->reference }}</div>
        <div class="kingdom">ROYAUME DU MAROC — MINISTÈRE DE L'ENSEIGNEMENT SUPÉRIEUR</div>
        <div class="university">{{ config('app.name') }}</div>

        <div class="title">DIPLÔME DE LICENCE</div>
        <div class="subtitle">{{ $template->name }}</div>

        <div class="body-text">
            Il est attesté que
            <div class="name">{{ $student->first_name }} {{ $student->last_name }}</div>
            @if ($student->birth_date)
                né(e) le {{ \Illuminate\Support\Carbon::parse($student->birth_date)->format('d/m/Y') }}@if($student->birth_place) à {{ $student->birth_place }}@endif
            @endif
            a satisfait aux exigences et obtenu le grade de
            @if ($template->level)
                <div class="level">{{ $template->level }}@if($template->field) en {{ $template->field }}@endif</div>
            @endif
            @if ($diploma->mention)
                <div class="mention">avec la mention « {{ $diploma->mention }} »</div>
            @endif
        </div>

        <div class="footer">
            <span class="col">@if ($diploma->academic_year) Année universitaire {{ $diploma->academic_year }} @endif</span>
            <span class="col">Délivré le {{ $diploma->created_at->format('d/m/Y') }}</span>
            <span class="col">Signature &amp; Cachet</span>
        </div>
    </div>
</body>
</html>
