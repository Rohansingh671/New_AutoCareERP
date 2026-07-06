<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Selected Bills</title>
    <style>
        {!! $styles !!}

        .combined-bill-page {
            page-break-after: always;
        }

        .combined-bill-page:last-child {
            page-break-after: auto;
        }
    </style>
</head>
<body>
    @foreach($billPages as $billPage)
        <div class="combined-bill-page">
            {!! $billPage !!}
        </div>
    @endforeach
</body>
</html>