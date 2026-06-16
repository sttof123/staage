<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Serif', serif; color: #1f2937; }
        .sheet {
            width: 100%;
            height: 540px;
            border: 10px solid #1e3a8a;
            padding: 30px 50px;
            text-align: center;
            position: relative;
        }
        .inner-border {
            border: 2px solid #c8a24a;
            height: 100%;
            padding: 24px 30px;
        }
        .kingdom { font-size: 13px; letter-spacing: 1px; color: #374151; }
        .university { font-size: 16px; font-weight: bold; margin-top: 4px; color: #1e3a8a; }
        .title {
            font-size: 40px;
            font-weight: bold;
            color: #1e3a8a;
            margin-top: 28px;
            letter-spacing: 2px;
        }
        .subtitle { font-size: 15px; color: #6b7280; margin-top: 6px; }
        .body-text { font-size: 16px; margin-top: 26px; line-height: 1.8; }
        .name {
            font-size: 30px;
            font-weight: bold;
            color: #111827;
            margin: 10px 0;
            text-transform: uppercase;
        }
        .level { font-size: 22px; font-weight: bold; color: #1e3a8a; margin-top: 8px; }
        .mention { font-size: 16px; color: #374151; margin-top: 8px; }
        .footer {
            position: absolute;
            bottom: 50px;
            left: 80px;
            right: 80px;
            font-size: 12px;
            color: #4b5563;
        }
        .footer .col { display: inline-block; width: 32%; text-align: center; }
        .ref { position: absolute; top: 18px; right: 30px; font-size: 10px; color: #9ca3af; }
        .seal {
            position: absolute;
            bottom: 60px;
            left: 50%;
            margin-left: -45px;
            width: 90px;
            height: 90px;
            border: 2px solid #c8a24a;
            border-radius: 50%;
            color: #c8a24a;
            font-size: 11px;
            line-height: 90px;
        }
    </style>
</head>
<body>
    <div class="sheet">
        <div class="inner-border">
            <div class="ref">Réf : {{ $diploma->reference }}</div>
            <div class="kingdom">ROYAUME DU MAROC</div>
            <div class="university">{{ config('app.name') }}</div>

            <div class="title">DIPLÔME</div>
            <div class="subtitle">{{ $template->name }}</div>

            <div class="body-text">
                Le présent diplôme est décerné à
                <div class="name">{{ $student->first_name }} {{ $student->last_name }}</div>
                @if ($student->birth_date)
                    né(e) le {{ \Illuminate\Support\Carbon::parse($student->birth_date)->format('d/m/Y') }}@if($student->birth_place) à {{ $student->birth_place }}@endif
                @endif
                @if ($student->cin_number)
                    <br>CIN : {{ $student->cin_number }}
                @endif

                @if ($template->level)
                    <div class="level">{{ $template->level }}@if($template->field) — {{ $template->field }}@endif</div>
                @endif
                @if ($diploma->mention)
                    <div class="mention">Mention : {{ $diploma->mention }}</div>
                @endif
            </div>

            <div class="seal">SCEAU</div>

            <div class="footer">
                <span class="col">
                    @if ($diploma->academic_year) Année : {{ $diploma->academic_year }} @endif
                </span>
                <span class="col">Fait le {{ $diploma->created_at->format('d/m/Y') }}</span>
                <span class="col">Le Doyen / La Présidence</span>
            </div>
        </div>
    </div>
</body>
</html>
