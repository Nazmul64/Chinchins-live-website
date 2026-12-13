<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Page Not Found | Chinchins Live</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark text-white d-flex align-items-center justify-content-center min-vh-100">
    <div class="text-center p-4" style="max-width: 480px;">
        <h1 class="display-3 fw-bold text-danger mb-2">404</h1>
        <h4 class="fw-bold mb-3">Campaign Page Not Found</h4>
        <p class="text-white-50 mb-4">
            The landing page <code>/{{ $slug ?? '' }}</code> is either inactive or does not exist.
        </p>
        <a href="{{ url('/') }}" class="btn btn-primary rounded-pill px-4">Go Home</a>
    </div>
</body>
</html>
