<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Selected Proforma Invoices</title>
    <style>
        {!! $styles !!}

        .combined-page {
            page-break-after: always;
        }

        .combined-page:last-child {
            page-break-after: auto;
        }
    </style>
</head>
<body>
    @foreach($pages as $page)
        <div class="combined-page">
            {!! $page !!}
        </div>
    @endforeach
</body>
</html>