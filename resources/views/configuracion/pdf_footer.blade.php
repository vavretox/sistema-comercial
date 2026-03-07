@php
    $signatures = collect($systemSettings['signatures'] ?? [])->take(3)->values();
@endphp
@if($signatures->isNotEmpty())
    <table class="doc-signatures">
        <tr>
            @foreach($signatures as $signature)
                <td>
                    <div class="doc-signatures-line"></div>
                    <strong>{{ $signature['name'] ?? '' }}</strong><br>
                    <span>{{ $signature['role'] ?? '' }}</span>
                </td>
            @endforeach
        </tr>
    </table>
@endif
@if(!empty($systemSettings['footer_text']))
    <div class="doc-footer-text">{{ $systemSettings['footer_text'] }}</div>
@endif
