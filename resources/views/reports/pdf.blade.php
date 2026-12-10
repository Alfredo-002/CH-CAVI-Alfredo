<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        @page {
            size: letter landscape;
            margin: 0.45in;
        }

        body {
            color: #1e293b;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 8pt;
        }

        .header {
            border-bottom: 2px solid #7f1d1d;
            margin-bottom: 14px;
            padding-bottom: 10px;
            width: 100%;
        }

        .logo {
            height: 38px;
            width: 152px;
        }

        .title {
            color: #7f1d1d;
            font-size: 15pt;
            font-weight: bold;
            margin: 4px 0 2px;
        }

        .meta {
            color: #475569;
            font-size: 8pt;
            line-height: 1.5;
        }

        .filters {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            margin: 10px 0 12px;
            padding: 7px 9px;
        }

        .filters strong {
            color: #7f1d1d;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        thead {
            display: table-header-group;
        }

        th {
            background: #7f1d1d;
            color: #fff;
            font-size: 7pt;
            font-weight: bold;
            padding: 7px 6px;
            text-align: left;
        }

        td {
            border: 1px solid #e2e8f0;
            font-size: 7.5pt;
            padding: 6px;
            vertical-align: top;
        }

        tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        tr {
            page-break-inside: avoid;
        }

        .empty {
            color: #64748b;
            font-style: italic;
            padding: 12px;
            text-align: center;
        }

        .footer {
            border-top: 1px solid #cbd5e1;
            color: #64748b;
            font-size: 7pt;
            margin-top: 14px;
            padding-top: 6px;
        }
    </style>
</head>
<body>
    <div class="header">
        <img class="logo" src="{{ $logo }}" alt="Grupo CAVI">
        <div class="title">{{ $report['title'] }}</div>
        <div class="meta">
            Gerencia: {{ $report['gerencia'] }}<br>
            Generado: {{ $report['generated_at'] }}
        </div>
    </div>

    <div class="filters">
        <strong>Filtros aplicados:</strong>
        @if ($report['filters'] === [])
            Sin filtros adicionales.
        @else
            {{ collect($report['filters'])->map(fn ($value, $label) => $label.': '.$value)->implode(' · ') }}
        @endif
    </div>

    <table>
        <thead>
            <tr>
                @foreach ($report['columns'] as $column)
                    <th>{{ $column }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($report['rows'] as $row)
                <tr>
                    @foreach ($row as $value)
                        <td>{{ is_scalar($value) ? $value : '' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="{{ count($report['columns']) }}">
                        No hay registros para los filtros seleccionados.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">Grupo CAVI · Capital Humano · Uso interno</div>
</body>
</html>
