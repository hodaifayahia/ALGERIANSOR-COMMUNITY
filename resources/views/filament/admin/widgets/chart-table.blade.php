{{--
    Screen-reader alternative of a chart widget (rendered visually hidden by Filament):
    one row per label, one column per dataset. Variables: $caption, $firstColumn, $data (Chart.js data).
--}}
<table>
    <caption>{{ $caption }}</caption>

    <thead>
        <tr>
            <th scope="col">{{ $firstColumn }}</th>

            @foreach ($data['datasets'] ?? [] as $dataset)
                <th scope="col">{{ $dataset['label'] }}</th>
            @endforeach
        </tr>
    </thead>

    <tbody>
        @foreach ($data['labels'] ?? [] as $index => $label)
            <tr>
                <th scope="row">{{ $label }}</th>

                @foreach ($data['datasets'] ?? [] as $dataset)
                    <td>{{ $dataset['data'][$index] ?? 0 }}</td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
