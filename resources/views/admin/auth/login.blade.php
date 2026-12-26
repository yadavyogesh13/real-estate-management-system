<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Admin Login | {{ config('app.name') }}</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            min-height: 100vh;
            background: #f3f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-card {
            width: 100%;
            max-width: 430px;
            border: 0;
            border-radius: 14px;
            box-shadow: 0 10px 35px rgba(0, 0, 0, .08);
        }

        .brand-title {
            font-weight: 700;
            color: #1e293b;
        }
    </style>
</head>

<body>

    <div class="container px-3">
        <div class="card login-card mx-auto">
            <div class="card-body p-4 p-md-5">

                <div class="text-center mb-4">
                    <h3 class="brand-title">Real Estate Admin</h3>
                    <p class="text-muted mb-0">Sign in to manage your business</p>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.login.store') }}">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label">Email Address</label>

                        <input type="email" name="email" class="form-control form-control-lg" value="{{ old('email') }}"
                            placeholder="admin@example.com" required autofocus>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password</label>

                        <input type="password" name="password" class="form-control form-control-lg"
                            placeholder="Enter your password" required>
                    </div>

                    <div class="form-check mb-4">
                        <input type="checkbox" name="remember" value="1" class="form-check-input" id="remember">

                        <label class="form-check-label" for="remember">
                            Remember me
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100">
                        Sign In
                    </button>
                </form>

            </div>
        </div>
    </div>

</body>

</html>