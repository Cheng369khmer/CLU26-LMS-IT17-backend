<!doctype html>
<html lang="km">
<head>
<meta charset="utf-8">
<style>
  body { font-family: 'Noto Sans Khmer', 'Khmer OS', sans-serif; font-size: 11px; color: #0f172a; }
  h1 { font-size: 16px; margin: 0 0 4px; }
  .meta { color: #64748b; margin-bottom: 10px; }
  .sum span { display: inline-block; margin-right: 24px; }
  table { width: 100%; border-collapse: collapse; margin-top: 10px; }
  th, td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; }
  th { background: #eee; }
  tr { page-break-inside: avoid; }
  .num { text-align: right; }
</style>
</head>
<body>
  <h1>{{ $report['title'] }}</h1>
  <div class="meta">Chenla University Library · Generated: {{ $report['generated_at'] }}</div>
  <div class="sum">
    @foreach ($report['summary'] as $s)
      <span>{{ $s['label'] }}: <strong>{{ $s['value'] }}</strong></span>
    @endforeach
  </div>
  <table>
    <thead>
      <tr>
        <th>No.</th>
        @foreach ($report['columns'] as $c)
          <th class="{{ $c['num'] ? 'num' : '' }}">{{ $c['label'] }}</th>
        @endforeach
      </tr>
    </thead>
    <tbody>
      @forelse ($report['rows'] as $row)
        <tr>
          <td>{{ $loop->iteration }}</td>
          @foreach ($report['columns'] as $c)
            <td class="{{ $c['num'] ? 'num' : '' }}">{{ $row[$c['key']] }}</td>
          @endforeach
        </tr>
      @empty
        <tr><td colspan="{{ count($report['columns']) + 1 }}">No data</td></tr>
      @endforelse
    </tbody>
  </table>
</body>
</html>
