{{-- DomPDF without the GD extension cannot draw transparent PNGs, so the PDF uses a JPG of the seal on white. --}}
<table class="rh">
    <tr>
        <td class="rh-logo-cell">
            <img class="rh-logo" alt="School logo" src="{{ public_path(config('labtrack.logo_print')) }}">
        </td>
        <td class="rh-title">
            <div class="rh-school">{{ config('labtrack.school_name') }}</div>
            <div class="rh-sub">Senior High School Department · {{ config('labtrack.lab_name') }}</div>
            <h1>{{ $title }}</h1>
        </td>
    </tr>
</table>
<div class="rh-gold"></div>
<table class="rmeta">
    <tr>
        <td>
            Date generated: {{ $generatedAt->format('F j, Y g:i A') }}
            @foreach ($filterLines as $line)
                <br>{{ $line }}
            @endforeach
        </td>
        <td style="text-align:right">Prepared by: {{ $preparedBy->name }}<br>{{ $preparedBy->role_label }}</td>
    </tr>
</table>
