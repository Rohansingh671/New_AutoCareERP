<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Selected Quotations</title>
    <style>
        {!! $styles !!}

        .combined-quotation-page {
            page-break-after: always;
        }

        .combined-quotation-page:last-child {
            page-break-after: auto;
        }
    </style>
</head>
<body>
    @foreach($quotationPages as $quotationPage)
        <div class="combined-quotation-page">
            {!! $quotationPage !!}
        </div>
    @endforeach
</body>
</html>