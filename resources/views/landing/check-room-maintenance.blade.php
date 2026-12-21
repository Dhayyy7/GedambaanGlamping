@php
    $setting = $setting ?? \App\Models\Setting::getSetting();
    $rawWa = $setting->wa_number ?? '';
    $waClean = preg_replace('/[^0-9]/', '', $rawWa);
    if (str_starts_with($waClean, '0')) {
        $waClean = '62' . substr($waClean, 1);
    }
    $waMessage = urlencode('Halo ' . ($setting->homestay_name ?? 'Gedambaan Glamping') . ', saya ingin menanyakan ketersediaan kamar.');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sedang Maintenance - {{ $setting->homestay_name ?? 'Gedambaan Glamping' }}</title>
    <meta name="robots" content="noindex, nofollow">

    <!-- Dynamic Favicon -->
    @if(!empty($setting->logo) && file_exists(public_path(ltrim($setting->logo, '/'))))
        <link rel="icon" type="image/png" href="/{{ ltrim($setting->logo, '/') }}">
    @else
        <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🏠</text></svg>">
    @endif

    <style>
        :root {
            --nusakos-bg: #f7f4ef;
            --nusakos-card-bg: #ffffff;
            --nusakos-brown: #8c7355;
            --nusakos-brown-dark: #6e583e;
            --nusakos-text-dark: #3a3229;
            --nusakos-text-muted: #82786c;
            --nusakos-border: #ede7de;
        }

        * {
            box-sizing: border-box;
        }

        body {
            background-color: var(--nusakos-bg);
            color: var(--nusakos-text-dark);
            font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .nusakos-navbar {
            position: sticky;
            top: 0;
            z-index: 100;
            background: #ffffff;
            border-bottom: 1px solid var(--nusakos-border);
            padding: 0.85rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        }

        .nusakos-nav-left {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .btn-back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            color: var(--nusakos-text-dark);
            text-decoration: none;
            font-weight: 700;
            font-size: 0.9rem;
            transition: color 0.2s ease;
        }

        .btn-back-link:hover {
            color: var(--nusakos-brown);
        }

        .brand-logo-text {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            text-decoration: none;
            color: var(--nusakos-text-dark);
            font-weight: 800;
            font-size: 1.15rem;
        }

        .brand-logo-img {
            height: 38px;
            width: auto;
            border-radius: 8px;
        }

        .btn-contact-header {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.55rem 1.25rem;
            border-radius: 50px;
            border: 1.5px solid var(--nusakos-text-dark);
            background: transparent;
            color: var(--nusakos-text-dark);
            font-weight: 700;
            font-size: 0.85rem;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .btn-contact-header:hover {
            background: var(--nusakos-text-dark);
            color: #ffffff;
        }

        .maintenance-wrapper {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2.5rem 1.25rem;
        }

        .maintenance-card {
            background: var(--nusakos-card-bg);
            border: 1px solid var(--nusakos-border);
            border-radius: 24px;
            max-width: 560px;
            width: 100%;
            padding: 3rem 2.25rem;
            text-align: center;
            box-shadow: 0 18px 40px rgba(58, 50, 41, 0.08);
        }

        .maintenance-icon {
            width: 84px;
            height: 84px;
            border-radius: 24px;
            background: #f5efe6;
            border: 1px solid var(--nusakos-border);
            color: var(--nusakos-brown);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.5rem;
        }

        .maintenance-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            background: #fef3c7;
            color: #92400e;
            padding: 0.35rem 0.9rem;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            margin-bottom: 1rem;
        }

        .maintenance-title {
            font-size: 1.65rem;
            font-weight: 800;
            color: var(--nusakos-text-dark);
            margin: 0 0 0.85rem;
            line-height: 1.3;
        }

        .maintenance-desc {
            font-size: 0.96rem;
            line-height: 1.7;
            color: var(--nusakos-text-muted);
            margin: 0 0 2rem;
        }

        .maintenance-actions {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.85rem;
            flex-wrap: wrap;
        }

        .btn-primary-wa {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            background: var(--nusakos-brown);
            color: #ffffff;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.92rem;
            padding: 0.85rem 1.6rem;
            border-radius: 999px;
            transition: background 0.2s ease, transform 0.2s ease;
        }

        .btn-primary-wa:hover {
            background: var(--nusakos-brown-dark);
            transform: translateY(-1px);
        }

        .btn-secondary-home {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            background: #ffffff;
            color: var(--nusakos-text-dark);
            text-decoration: none;
            font-weight: 700;
            font-size: 0.92rem;
            padding: 0.85rem 1.6rem;
            border-radius: 999px;
            border: 1.5px solid var(--nusakos-border);
            transition: all 0.2s ease;
        }

        .btn-secondary-home:hover {
            border-color: var(--nusakos-brown);
            color: var(--nusakos-brown);
        }

        @media (max-width: 576px) {
            .maintenance-card {
                padding: 2.25rem 1.5rem;
            }
            .maintenance-title {
                font-size: 1.35rem;
            }
            .maintenance-actions a {
                width: 100%;
            }
        }
    </style>
</head>
<body>

    <header class="nusakos-navbar">
        <div class="nusakos-nav-left">
            <a href="{{ route('home') }}" class="btn-back-link">
                &larr; Beranda
            </a>
            <a href="{{ route('home') }}" class="brand-logo-text">
                @if(!empty($setting->logo) && file_exists(public_path(ltrim($setting->logo, '/'))))
                    <img src="/{{ ltrim($setting->logo, '/') }}" alt="{{ $setting->homestay_name ?? 'Logo' }}" class="brand-logo-img">
                @endif
                <span>{{ $setting->homestay_name ?? 'Gedambaan Glamping' }}</span>
            </a>
        </div>

        @if(!empty($waClean))
            <a href="https://wa.me/{{ $waClean }}?text={{ $waMessage }}" target="_blank" rel="noopener" class="btn-contact-header">
                Hubungi Kami
            </a>
        @endif
    </header>

    <main class="maintenance-wrapper">
        <div class="maintenance-card">
            <div class="maintenance-icon" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
                </svg>
            </div>

            <div class="maintenance-badge">
                Sedang Maintenance
            </div>

            <h1 class="maintenance-title">Halaman Cek Ketersediaan Sedang Dalam Pemeliharaan</h1>

            <p class="maintenance-desc">
                Mohon maaf atas ketidaknyamanannya. Saat ini halaman kalender ketersediaan kamar sedang kami perbarui agar layanan menjadi lebih baik. Untuk cek tanggal kosong dan reservasi, silakan hubungi kami langsung melalui WhatsApp.
            </p>

            <div class="maintenance-actions">
                @if(!empty($waClean))
                    <a href="https://wa.me/{{ $waClean }}?text={{ $waMessage }}" target="_blank" rel="noopener" class="btn-primary-wa">
                        Hubungi via WhatsApp
                    </a>
                @endif
                <a href="{{ route('home') }}" class="btn-secondary-home">
                    Kembali ke Beranda
                </a>
            </div>
        </div>
    </main>

</body>
</html>
