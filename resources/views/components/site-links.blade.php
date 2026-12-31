<div class="site-links">
    <div class="about">
        <a class="brand" href="/"><img src="/image/kebun.svg" alt="" width="40" height="40">Intercropping</a>
        <p>Pantau kondisi kebun, telusuri riwayat sensor, dan ikuti penyiraman di tiap petak.</p>
    </div>
    <nav aria-label="Jelajahi">
        <h2>Jelajahi</h2>
        <a href="/#beranda">Beranda</a>
        <a href="/#fitur">Fitur</a>
        <a href="/#cara-kerja">Cara kerja</a>
    </nav>
    <nav aria-label="Akun">
        <h2>Akun</h2>
        @guest
            <a href="{{ route('login') }}">Masuk</a>
            <a href="{{ route('register') }}">Daftar</a>
            <a href="{{ route('password.request') }}">Lupa kata sandi</a>
        @else
            @if(auth()->user()->hasVerifiedEmail())
                <a href="{{ route('dashboard') }}">Ringkasan kebun</a>
                <a href="{{ route('tabelhistori') }}">Histori sensor</a>
            @endif
            <a href="{{ route('profile.edit') }}">Profil</a>
        @endguest
    </nav>
    <div>
        <h2 id="contact-title">Kontak</h2>
        <nav aria-labelledby="contact-title" class="contacts">
            <a href="https://haniefufuda.tech" aria-label="Situs web haniefufuda.tech" title="haniefufuda.tech"><x-icon name="globe" /></a>
            <a href="https://www.linkedin.com/in/haniefu-fuda/" aria-label="LinkedIn haniefu-fuda" title="LinkedIn · haniefu-fuda"><x-icon name="linkedin" /></a>
            <a href="mailto:haniefhuda03@gmail.com" aria-label="Email haniefhuda03@gmail.com" title="haniefhuda03@gmail.com"><x-icon name="mail" /></a>
        </nav>
    </div>
</div>
<div class="credits">
    <span>© {{ now()->year }} Intercropping Technology. Hak cipta dilindungi. <span class="creator">Created by Kaitoo</span></span>
    <a href="#top">Kembali ke atas ↑</a>
</div>
