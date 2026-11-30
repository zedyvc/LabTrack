<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 28px 30px; }
        body { font-family: DejaVu Sans, sans-serif; color: #1a2620; font-size: 11px; }
        @include('reports._styles')
    </style>
</head>
<body>
    @include('reports._header')
    @include('reports._table')
    <div class="sign">
        Prepared by<br><br><br>
        <div class="line"><b>{{ $preparedBy->name }}</b><br>{{ $preparedBy->role_label }}</div>
    </div>
</body>
</html>
