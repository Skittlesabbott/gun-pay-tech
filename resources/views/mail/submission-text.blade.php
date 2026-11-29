{!! $title !!}
Submitted {!! $when !!} from the Gun Pay Tech website.
Reply to this email to reach the sender.
@foreach ($sections as $section)

@if ($section['title'])
{!! mb_strtoupper($section['title']) !!}
@endif
@foreach ($section['rows'] as $row)
@if ($row['type'] === 'file')
{!! $row['label'] !!}: {!! $statement ? $statement['name'].' ('.number_format($statement['size'] / 1048576, 1).' MB)' : '—' !!}
@if ($statement)
  Download (private link, expires {!! $statement['expires']->format('M j, Y g:i A T') !!}; file deleted after 30 days):
  {!! $statement['url'] !!}
@endif
@else
{!! $row['label'] !!}: {!! $row['value'] ?? '—' !!}
@endif
@endforeach
@endforeach
@if ($consent)

CONSENT
Consent given: Yes — {!! $consent['at']->format('l, F j, Y \a\t g:i:s A T') !!} (IP {!! $consent['ip'] !!})
Checkbox text: "{!! $consent['text'] !!}"
@endif
