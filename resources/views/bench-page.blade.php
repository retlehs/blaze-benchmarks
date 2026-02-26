<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Blaze Composer Benchmark</title>
</head>
<body>
    <main>
        @foreach ($rows as $i)
            <x-bench.card :index="$i" :title="'Row '.$i">
                <x-bench.metric label="score" :score="$i * 3" />
                <x-bench.badge label="tag" :index="$i" />
            </x-bench.card>
        @endforeach
    </main>
</body>
</html>
