<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrator Login</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.6.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        body {
            background: #f4f6f9;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Roboto, Arial, sans-serif;
            margin: 0;
        }

        .login-card {
            width: 100%;
            max-width: 400px;
            background: #fff;
            border-radius: 6px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
            padding: 2.5rem 2rem;
        }

        .login-card h3 {
            font-weight: 600;
            margin-bottom: 0.25rem;
        }

        .login-card p.subtitle {
            color: #6c757d;
            font-size: 0.9rem;
            margin-bottom: 1.75rem;
        }

        .form-group label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #444;
        }

        .form-control {
            border-radius: 4px;
            padding: 0.6rem 0.75rem;
        }

        .btn-login {
            background: #3c5aa6;
            border: none;
            color: #fff;
            font-weight: 600;
            padding: 0.65rem;
            border-radius: 4px;
            width: 100%;
        }

        .btn-login:hover {
            background: #324a8a;
            color: #fff;
        }

        .toggle-eye {
            cursor: pointer;
            background: #fff;
            border: 1px solid #ced4da;
            border-left: none;
        }

        .alert-error {
            background: #fdecea;
            color: #b52a1d;
            border: 1px solid #f5c2c0;
            padding: 0.6rem 0.9rem;
            border-radius: 4px;
            font-size: 0.85rem;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>

    <div class="login-card">
        <h3>Administrator Login</h3>
        <p class="subtitle">Sign in to continue</p>

        @if (session('login_error'))
            <div class="alert-error">
                {{ session('login_error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert-error">
                @foreach ($errors->all() as $error)
                    {{ $error }}<br>
                @endforeach
            </div>
        @endif

        <form action="{{ route('admin.login') }}" method="POST">
            {{ csrf_field() }}

            <div class="form-group">
                <label for="loginName">Email</label>
                <input type="text" class="form-control" id="loginName" name="email"
                    value="{{ old('email') }}" placeholder="Enter email" required autofocus>
            </div>

            <div class="form-group">
                <label for="loginPassword">Password</label>
                <div class="input-group">
                    <input type="password" class="form-control" id="loginPassword" name="password"
                        placeholder="Enter password" required>
                    <div class="input-group-append">
                        <button type="button" class="btn toggle-eye" id="togglePassword">
                            <i class="fas fa-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-login mt-2">LOGIN</button>
        </form>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script>
        document.getElementById('togglePassword').addEventListener('click', function () {
            const pwd = document.getElementById('loginPassword');
            const icon = document.getElementById('toggleIcon');
            const isPassword = pwd.type === 'password';
            pwd.type = isPassword ? 'text' : 'password';
            icon.classList.toggle('fa-eye');
            icon.classList.toggle('fa-eye-slash');
        });
    </script>
</body>
</html>