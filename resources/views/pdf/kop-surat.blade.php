<div style="text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px;">
    <table width="100%" style="border-collapse: collapse;">
        <tr>
            <td width="20%" style="text-align: center; vertical-align: middle;">
                @if($company['logo'])
                    <img src="{{ $company['logo'] }}" style="height: 80px; width: auto; max-width: 100%;">
                @else
                    {{-- Placeholder if logo is missing --}}
                    <div style="font-size: 10px; color: #999;">[Logo]</div>
                @endif
            </td>
            <td width="80%" style="text-align: center; vertical-align: middle; padding-left: 10px;">
                <h2 style="margin: 0; padding: 0; text-transform: uppercase; font-size: 18pt; line-height: 1.2;">{{ $company['name'] }}</h2>
                <div style="margin: 5px 0 0 0; font-size: 10pt;">
                    {{ $company['address'] }}<br>
                    Telp: {{ $company['phone'] }} | Email: {{ $company['email'] }}
                </div>
            </td>
        </tr>
    </table>
</div>
