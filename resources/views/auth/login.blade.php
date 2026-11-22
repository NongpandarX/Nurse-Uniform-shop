<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Sarabun', sans-serif; }
        body { min-height: 100vh; color: #19364f; background: #f4f9fd; }
        .login-layout { min-height: 100vh; display: grid; grid-template-columns: minmax(340px, 1fr) minmax(430px, .9fr); }
        .login-aside { position: relative; overflow: hidden; display: flex; flex-direction: column; justify-content: space-between; padding: clamp(2rem, 6vw, 5.5rem); color: white; background: linear-gradient(145deg, #056a9f 0%, #0789bf 55%, #38b7d9 100%); }
        .login-aside::before, .login-aside::after { content: ''; position: absolute; width: 360px; height: 360px; border: 1px solid rgba(255,255,255,.18); border-radius: 50%; }
        .login-aside::before { right: -155px; top: 12%; box-shadow: 0 0 0 32px rgba(255,255,255,.05), 0 0 0 72px rgba(255,255,255,.04); }
        .login-aside::after { left: -220px; bottom: -235px; width: 440px; height: 440px; }
        .brand { position: relative; z-index: 1; display: flex; align-items: center; gap: .8rem; font-size: 1.05rem; font-weight: 700; }
        .brand-mark { display: grid; place-items: center; width: 46px; height: 46px; border: 1px solid rgba(255,255,255,.35); border-radius: 14px; background: rgba(255,255,255,.15); font-size: 1.4rem; }
        .aside-copy { position: relative; z-index: 1; max-width: 510px; padding: 3rem 0; }
        .aside-copy .eyebrow { margin-bottom: 1rem; color: #d4f3ff; font-size: .8rem; font-weight: 700; letter-spacing: .14em; }
        .aside-copy h1 { max-width: 480px; font-size: clamp(2rem, 4vw, 3.4rem); line-height: 1.3; }
        .aside-copy p { max-width: 440px; margin-top: 1rem; color: rgba(255,255,255,.82); line-height: 1.8; }
        .aside-footer { position: relative; z-index: 1; color: rgba(255,255,255,.72); font-size: .82rem; }
        .login-panel { display: grid; place-items: center; padding: 2rem; }
        .login-card { width: 100%; max-width: 440px; padding: clamp(1.5rem, 4vw, 2.5rem); border: 1px solid #e1edf6; border-radius: 1.25rem; background: #fff; box-shadow: 0 18px 55px rgba(24, 78, 119, .09); }
        .form-heading { margin-bottom: 1.8rem; }
        .form-heading h2 { color: #15466b; font-size: 1.6rem; }
        .form-heading p { margin-top: .35rem; color: #6b8295; font-size: .9rem; }
        .form-group { margin-bottom: 1.2rem; }
        label { display: block; margin-bottom: .45rem; color: #34556f; font-size: .875rem; font-weight: 600; }
        input[type="text"], input[type="password"] { width: 100%; padding: .85rem 1rem; border: 1px solid #d4e3ed; border-radius: .7rem; background: #fbfdff; color: #17334c; font-size: 1rem; outline: none; transition: border-color .2s, box-shadow .2s; }
        input:focus { border-color: #1593c8; box-shadow: 0 0 0 3px #d7f0fc; }
        .error-message { margin-top: .4rem; color: #c2415d; font-size: .8125rem; }
        .btn-submit { width: 100%; padding: .9rem 1rem; border: 0; border-radius: .7rem; background: #087eb8; color: white; font-size: 1rem; font-weight: 700; cursor: pointer; box-shadow: 0 8px 18px rgba(8,126,184,.2); transition: background .2s, transform .2s; }
        .btn-submit:hover { transform: translateY(-1px); background: #066b9e; }
        .hint-box { margin-top: 1.4rem; padding: .9rem 1rem; border: 1px solid #d9edf8; border-radius: .7rem; background: #f2f9fd; color: #4d6c83; font-size: .82rem; line-height: 1.65; }
        @media (max-width: 800px) { .login-layout { grid-template-columns: 1fr; } .login-aside { min-height: 270px; padding: 1.5rem; } .aside-copy { padding: 2rem 0 1rem; } .aside-copy h1 { font-size: 1.8rem; } .aside-copy p { margin-top: .5rem; } .aside-footer { display: none; } .login-panel { padding: 1.25rem; } }
    </style>
</head>
<body>
    <main class="login-layout">
      <section class="login-aside" aria-label="ร้านชุดพยาบาล มินลดา">
        <div class="brand">
            <img src="{{ asset('images/logo.png') }}" alt="Logo" style="width: 48px; height: 48px; object-fit: contain; border-radius: 12px; background: rgba(255,255,255,0.95); padding: 4px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
            <span>ร้านชุดพยาบาล มินลดา</span>
        </div>
        <div class="aside-copy">
            <p class="eyebrow">MINLADA NURSE SHOP</p>
            <h1>ยินดีต้อนรับ<br>เข้าสู่ระบบจัดการร้าน</h1>
            <p>ดูแลการทำงานในแต่ละวันได้ง่ายขึ้น ทั้งข้อมูลสาขา พนักงาน และสินค้า ในพื้นที่เดียว</p>
        </div>
        <p class="aside-footer">ระบบจัดการร้านชุดพยาบาล มินลดา</p>
      </section>
      <section class="login-panel">
       <div class="login-card">
        <div class="form-heading"><h2>เข้าสู่ระบบ</h2><p>กรอกรหัสพนักงานและรหัสผ่านเพื่อดำเนินการต่อ</p></div>

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="form-group">
                <label for="employee_code">รหัสพนักงาน</label>
                <input type="text" id="employee_code" name="employee_code" value="{{ old('employee_code') }}" required autofocus autocomplete="username" placeholder="กรอกรหัสพนักงาน">
                @error('employee_code')
                    <p class="error-message">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label for="password">รหัสผ่าน</label>
                <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="กรอกรหัสผ่าน">
                @error('password')
                    <p class="error-message">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="btn-submit">เข้าสู่ระบบ</button>
        </form>

        <div class="hint-box">สำหรับพนักงานและผู้ดูแลระบบ กรุณาใช้บัญชีที่ได้รับจากผู้ดูแลระบบ</div>
       </div>
      </section>
    </main>
</body>
</html>
