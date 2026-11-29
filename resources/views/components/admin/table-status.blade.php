@props(['status'])
<span class="cv-status cv-status--{{ $status }}">{{ __(ucfirst($status)) }}</span>
