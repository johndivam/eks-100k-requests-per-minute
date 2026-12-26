<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Contact us</title>
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 20px;
      font-family: system-ui, sans-serif; color: #0f172a;
      background: linear-gradient(135deg, #4f46e5, #0ea5e9); }
    .card { width: 100%; max-width: 440px; background: #fff; padding: 32px;
      border-radius: 20px; box-shadow: 0 20px 50px rgb(0 0 0 / .2); }
    h1 { margin: 0 0 4px; }
    .sub { margin: 0 0 24px; color: #64748b; }
    label { display: block; margin-bottom: 14px; font-size: 14px; font-weight: 600; }
    input, textarea { width: 100%; margin-top: 6px; padding: 12px 14px; font: inherit;
      border: 1px solid #cbd5e1; border-radius: 10px; }
    input:focus, textarea:focus { outline: 3px solid #c7d2fe; border-color: #4f46e5; }
    button { width: 100%; padding: 13px; border: 0; border-radius: 10px; cursor: pointer;
      background: #4f46e5; color: #fff; font: inherit; font-weight: 600; }
    button:hover { background: #4338ca; }
    .success { padding: 12px; border-radius: 10px; background: #dcfce7; color: #166534; }
    .error { display: block; margin-top: 4px; color: #dc2626; font-weight: 400; }
  </style>
</head>
<body>
  <main class="card">
    <h1>Contact us</h1>
    <p class="sub">Fill in the form and we will get back to you.</p>

    @if (session('success'))
      <p class="success">{{ session('success') }}</p>
    @endif

    <form method="POST" action="{{ route('submission.store') }}">
      @csrf

      <label>Name
        <input name="name" value="{{ old('name') }}" maxlength="100" required>
        @error('name') <span class="error">{{ $message }}</span> @enderror
      </label>

      <label>Phone
        <input name="phone" type="tel" value="{{ old('phone') }}" maxlength="20" required>
        @error('phone') <span class="error">{{ $message }}</span> @enderror
      </label>

      <label>Email
        <input name="email" type="email" value="{{ old('email') }}" required>
        @error('email') <span class="error">{{ $message }}</span> @enderror
      </label>

      <label>Message
        <textarea name="message" rows="4" maxlength="1000" required>{{ old('message') }}</textarea>
        @error('message') <span class="error">{{ $message }}</span> @enderror
      </label>

      <button type="submit">Send message</button>
    </form>
   </main>
</body>
</html>