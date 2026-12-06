<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="refresh" content="0;url={{ $url }}">
    <title>Returning to your salon&hellip;</title>
</head>
<body>
    <p>Returning to your salon&hellip; <a href="{{ $url }}">Continue</a></p>
    <script>window.location.replace(@json($url));</script>
</body>
</html>
