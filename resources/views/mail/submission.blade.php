<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><title>{{ $subjectLine }}</title></head>
<body style="margin:0;padding:24px;background:#F3F5F8;font-family:Arial,Helvetica,sans-serif;color:#1B2433">
<div style="max-width:640px;margin:0 auto;background:#FFFFFF;border-radius:6px;padding:28px">
<h1 style="margin:0 0 4px;font-size:22px;color:#0F2341">{{ $title }}</h1>
<p style="margin:0 0 20px;font-size:14px;color:#4A5568">Submitted {{ $when }} from the Gun Pay Tech website. Reply to this email to reach the sender.</p>

@foreach ($sections as $section)
@if ($section['title'])
<h2 style="margin:24px 0 8px;font-size:17px;color:#0F2341;text-transform:uppercase">{{ $section['title'] }}</h2>
@endif
<table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;border-collapse:collapse;font-size:15px">
@foreach ($section['rows'] as $row)
<tr>
<th scope="row" style="text-align:left;vertical-align:top;padding:8px 12px 8px 0;border-bottom:1px solid #E2E8F0;width:42%;font-weight:600">{{ $row['label'] }}</th>
<td style="vertical-align:top;padding:8px 0;border-bottom:1px solid #E2E8F0;white-space:pre-wrap">@if ($row['type'] === 'file')@if ($statement)<a href="{{ $statement['url'] }}" style="color:#B3101F;font-weight:700">Download {{ $statement['name'] }}</a> ({{ number_format($statement['size'] / 1048576, 1) }} MB)<br><span style="font-size:13px;color:#4A5568">Private link, expires {{ $statement['expires']->format('M j, Y g:i A T') }}. The file is deleted after 30 days. Please don't forward this link.</span>@else—@endif @else{{ $row['value'] ?? '—' }}@endif</td>
</tr>
@endforeach
</table>
@endforeach

@if ($consent)
<h2 style="margin:24px 0 8px;font-size:17px;color:#0F2341;text-transform:uppercase">Consent</h2>
<p style="margin:0;font-size:15px"><strong>Consent given: Yes</strong> — {{ $consent['at']->format('l, F j, Y \a\t g:i:s A T') }} (IP {{ $consent['ip'] }})</p>
<p style="margin:6px 0 0;font-size:13px;color:#4A5568">Checkbox text: “{{ $consent['text'] }}”</p>
@endif
</div>
</body>
</html>
