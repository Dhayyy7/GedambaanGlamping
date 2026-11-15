@extends('admin.layouts.app')

@section('title', 'Input Weekend & Libur Khusus')
@section('page_title', 'Kelola Tanggal Libur & Rate Weekend Khusus')

@section('styles')
<style>
    .subnav-tabs {
        display: flex;
        gap: 0.75rem;
        margin-bottom: 1.5rem;
        flex-wrap: wrap;
    }

    .subnav-tab {
        display: inline-flex;
        align-items: center;
        gap: 0.55rem;
        padding: 0.65rem 1.15rem;
        border-radius: 12px;
        font-size: 0.88rem;
        font-weight: 700;
        text-decoration: none;
        background: #ffffff;
        color: #475569;
        border: 1px solid #e2e8f0;
        box-shadow: 0 2px 4px rgba(0,0,0,0.03);
        transition: all 0.2s ease;
    }

    .subnav-tab:hover {
        border-color: #7e22ce;
        color: #7e22ce;
    }

    .subnav-tab.active {
        background: linear-gradient(135deg, #7e22ce, #6366f1);
        color: #ffffff;
        border-color: transparent;
        box-shadow: 0 6px 15px rgba(126, 34, 206, 0.25);
    }

    .kpi-mini-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 1.25rem;
        margin-bottom: 1.5rem;
    }

    .kpi-mini-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        padding: 1.25rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        box-shadow: 0 4px 6px -1px rgba(0,0,0,0.04);
    }

    .kpi-mini-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
        flex-shrink: 0;
    }

    .badge-manual {
        background-color: #f3e8ff;
        color: #7e22ce;
        border: 1px solid #d8b4fe;
        padding: 0.2rem 0.6rem;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
    }

    .badge-national {
        background-color: #e0e7ff;
        color: #4338ca;
        border: 1px solid #c7d2fe;
        padding: 0.2rem 0.6rem;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
    }

    /* Modal Styles */
    .modal-backdrop {
        position: fixed;
        inset: 0;
        background-color: rgba(15, 23, 42, 0.6);
        backdrop-filter: blur(4px);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 1000;
        opacity: 0;
        visibility: hidden;
        transition: all 0.25s ease;
    }

    .modal-backdrop.show {
        opacity: 1;
        visibility: visible;
    }

    .modal-card {
        background: #ffffff;
        width: 100%;
        max-width: 500px;
        border-radius: 20px;
        padding: 1.75rem;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        transform: translateY(20px);
        transition: transform 0.25s ease;
    }

    .modal-backdrop.show .modal-card {
        transform: translateY(0);
    }
</style>
@endsection

@section('content')

<!-- Sub-Menu Navigation Tabs -->
<div class="subnav-tabs">
    <a href="{{ route('admin.rooms.details') }}" class="subnav-tab">
        <i class="fa-solid fa-calendar-days"></i>
        <span>Detail Kamar & Kalender Ketersediaan</span>
    </a>
    <a href="{{ route('admin.holidays.index') }}" class="subnav-tab active">
        <i class="fa-solid fa-calendar-plus"></i>
        <span>Input Weekend & Rate Tanggal Khusus</span>
    </a>
</div>

<!-- Ringkasan Info -->
<div class="kpi-mini-grid">
    <div class="kpi-mini-card">
        <div class="kpi-mini-icon" style="background: #f3e8ff; color: #7e22ce;">
            <i class="fa-solid fa-calendar-check"></i>
        </div>
        <div>
            <div style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Input Weekend / Khusus (Manual)</div>
            <div style="font-size: 1.4rem; font-weight: 800; color: #0f172a;">{{ $customHolidays->count() }} Tanggal</div>
            <div style="font-size: 0.75rem; color: #7e22ce; font-weight: 600;">Otomatis memakai Harga Weekend</div>
        </div>
    </div>

    <div class="kpi-mini-card">
        <div class="kpi-mini-icon" style="background: #e0e7ff; color: #4338ca;">
            <i class="fa-solid fa-flag"></i>
        </div>
        <div>
            <div style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Libur Nasional ({{ $selectedYear }})</div>
            <div style="font-size: 1.4rem; font-weight: 800; color: #0f172a;">{{ $nationalHolidays->count() }} Tanggal</div>
            <div style="font-size: 0.75rem; color: #4338ca; font-weight: 600;">Terdaftar di Kalender {{ $selectedYear }}</div>
        </div>
    </div>

    <div class="kpi-mini-card">
        <div class="kpi-mini-icon" style="background: #dcfce7; color: #16a34a;">
            <i class="fa-solid fa-circle-info"></i>
        </div>
        <div>
            <div style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Aturan Rate Weekend</div>
            <div style="font-size: 0.9rem; font-weight: 700; color: #0f172a;">Jumat, Sabtu & Tanggal di Daftar Ini</div>
            <div style="font-size: 0.75rem; color: #16a34a; font-weight: 600;">Berwarna Ungu di Kalender Kamar</div>
        </div>
    </div>
</div>

<!-- Form Input Tanggal Weekend / Rate Khusus -->
<div class="card" style="border: 1px solid #e9d5ff; background: linear-gradient(to bottom right, #ffffff, #faf5ff);">
    <h2 class="card-title" style="color: #6b21a8; margin-bottom: 0.35rem;">
        <i class="fa-solid fa-calendar-plus" style="color: #7e22ce;"></i>
        Input Tanggal Rate Weekend / Libur Khusus Baru
    </h2>
    <p style="font-size: 0.82rem; color: #64748b; margin-bottom: 1.25rem;">
        Tambahkan 1 tanggal atau rentang tanggal sekaligus (misal: Cuti Bersama, Libur Sekolah, atau High Season) agar otomatis dihitung menggunakan <strong>Harga Weekend</strong> saat pemesanan.
    </p>

    <form action="{{ route('admin.holidays.store') }}" method="POST">
        @csrf
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; align-items: end;">
            <div class="form-group" style="margin-bottom: 0;">
                <label for="date" class="form-label">Dari Tanggal / Tanggal Khusus <span style="color: #dc2626;">*</span></label>
                <input type="date" id="date" name="date" value="{{ old('date') }}" class="form-input" required onchange="syncEndDateMin()">
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label for="end_date" class="form-label">Sampai Tanggal <span style="font-weight: 400; color: #64748b;">(Opsional, jika &gt; 1 hari)</span></label>
                <input type="date" id="end_date" name="end_date" value="{{ old('end_date') }}" class="form-input">
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label for="name" class="form-label">Keterangan Rate Weekend / Libur <span style="color: #dc2626;">*</span></label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" class="form-input" placeholder="Contoh: Rate Weekend Khusus / Cuti Bersama / High Season" required>
            </div>

            <div>
                <button type="submit" class="btn-submit" style="background-color: #7e22ce; width: 100%; justify-content: center; padding: 0.78rem 1.25rem; box-shadow: 0 4px 12px rgba(126, 34, 206, 0.3);">
                    <i class="fa-solid fa-plus-circle"></i>
                    <span>Simpan Tanggal Weekend</span>
                </button>
            </div>
        </div>
    </form>
</div>

<!-- TABEL 1: Daftar Input Weekend & Tanggal Khusus Manual Admin -->
<div class="card">
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.15rem;">
        <div>
            <h2 class="card-title" style="margin-bottom: 0.2rem;">
                <i class="fa-solid fa-star" style="color: #7e22ce;"></i>
                Daftar Input Weekend & Tanggal Khusus (Input Manual Admin)
            </h2>
            <div style="font-size: 0.8rem; color: #64748b;">
                Semua tanggal yang Anda input secara manual akan langsung tampil di daftar ini.
            </div>
        </div>
        <span class="badge-manual" style="font-size: 0.8rem; padding: 0.35rem 0.8rem;">
            {{ $customHolidays->count() }} Tanggal Manual Terdaftar
        </span>
    </div>

    <div style="overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 12px;">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 55px;">No</th>
                    <th>Tanggal</th>
                    <th>Hari</th>
                    <th>Keterangan</th>
                    <th>Tipe Rate</th>
                    <th style="text-align: center; width: 140px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($customHolidays as $idx => $h)
                <tr>
                    <td style="font-weight: 600; color: #64748b;">{{ $idx + 1 }}</td>
                    <td style="font-weight: 800; color: #7e22ce;">
                        {{ \Carbon\Carbon::parse($h->date)->translatedFormat('d F Y') }}
                    </td>
                    <td style="font-weight: 600;">
                        {{ \Carbon\Carbon::parse($h->date)->translatedFormat('l') }}
                    </td>
                    <td style="font-weight: 600; color: #1e293b;">{{ $h->name }}</td>
                    <td>
                        <span class="badge-manual">
                            <i class="fa-solid fa-tag"></i> Rate Weekend Khusus
                        </span>
                    </td>
                    <td style="text-align: center;">
                        <div style="display: inline-flex; gap: 0.4rem;">
                            <button type="button" onclick="openEditHolidayModal({{ $h->id }}, '{{ \Carbon\Carbon::parse($h->date)->format('Y-m-d') }}', '{{ addslashes($h->name) }}')" style="background: #e0e7ff; color: #4338ca; border: none; padding: 0.35rem 0.65rem; border-radius: 8px; cursor: pointer; font-size: 0.78rem; font-weight: 600;" title="Edit">
                                <i class="fa-solid fa-pen"></i> Edit
                            </button>
                            <form action="{{ route('admin.holidays.destroy', $h->id) }}" method="POST" onsubmit="return confirm('Hapus tanggal weekend khusus ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" style="background: #fee2e2; color: #dc2626; border: none; padding: 0.35rem 0.65rem; border-radius: 8px; cursor: pointer; font-size: 0.78rem; font-weight: 600;" title="Hapus">
                                    <i class="fa-solid fa-trash"></i> Hapus
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align: center; padding: 2rem; color: #94a3b8;">
                        <i class="fa-solid fa-calendar-plus" style="font-size: 1.75rem; color: #cbd5e1; margin-bottom: 0.5rem; display: block;"></i>
                        Belum ada tanggal weekend khusus yang diinput manual. Silakan tambahkan melalui form di atas.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- TABEL 2: Daftar Hari Libur Nasional Otomatis (Filter Per Tahun) -->
<div class="card">
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.15rem;">
        <div>
            <h2 class="card-title" style="margin-bottom: 0.2rem;">
                <i class="fa-solid fa-calendar-day" style="color: #4f46e5;"></i>
                Daftar Hari Libur Nasional Otomatis (Tahun {{ $selectedYear }})
            </h2>
            <div style="font-size: 0.8rem; color: #64748b;">
                Daftar tanggal merah kalender nasional pada tahun <strong>{{ $selectedYear }}</strong> yang juga otomatis memakai harga weekend.
            </div>
        </div>

        <form action="{{ route('admin.holidays.index') }}" method="GET" style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
            <label for="year_filter" style="font-size: 0.82rem; font-weight: 700; color: #475569;">Filter Tahun:</label>
            <select id="year_filter" name="year" class="form-select" style="width: auto; padding: 0.45rem 0.9rem; border-radius: 8px; font-weight: 700;" onchange="this.form.submit()">
                @foreach($availableYears as $yr)
                    <option value="{{ $yr }}" {{ (int)$yr === (int)$selectedYear ? 'selected' : '' }}>Tahun {{ $yr }}</option>
                @endforeach
            </select>

            <input type="text" name="search" value="{{ $search }}" class="form-input" placeholder="Cari keterangan libur..." style="width: 210px; padding: 0.45rem 0.85rem;">
            <button type="submit" class="btn-submit" style="padding: 0.48rem 0.9rem; font-size: 0.82rem;">
                <i class="fa-solid fa-magnifying-glass"></i> Cari
            </button>
            @if($search !== '')
                <a href="{{ route('admin.holidays.index', ['year' => $selectedYear]) }}" style="font-size: 0.8rem; color: #dc2626; text-decoration: none; font-weight: 600;">Reset</a>
            @endif
        </form>
    </div>

    <div style="overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 12px;">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 55px;">No</th>
                    <th>Tanggal</th>
                    <th>Hari</th>
                    <th>Keterangan Hari Libur Nasional</th>
                    <th>Status</th>
                    <th style="text-align: center; width: 140px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($nationalHolidays as $idx => $nh)
                <tr>
                    <td style="font-weight: 600; color: #64748b;">{{ $idx + 1 }}</td>
                    <td style="font-weight: 700; color: #4338ca;">
                        {{ \Carbon\Carbon::parse($nh->date)->translatedFormat('d F Y') }}
                    </td>
                    <td>{{ \Carbon\Carbon::parse($nh->date)->translatedFormat('l') }}</td>
                    <td>{{ $nh->name }}</td>
                    <td>
                        <span class="badge-national">
                            <i class="fa-solid fa-flag"></i> Libur Nasional
                        </span>
                    </td>
                    <td style="text-align: center;">
                        <div style="display: inline-flex; gap: 0.4rem;">
                            <button type="button" onclick="openEditHolidayModal({{ $nh->id }}, '{{ \Carbon\Carbon::parse($nh->date)->format('Y-m-d') }}', '{{ addslashes($nh->name) }}')" style="background: #e0e7ff; color: #4338ca; border: none; padding: 0.35rem 0.65rem; border-radius: 8px; cursor: pointer; font-size: 0.78rem; font-weight: 600;" title="Edit">
                                <i class="fa-solid fa-pen"></i> Edit
                            </button>
                            <form action="{{ route('admin.holidays.destroy', $nh->id) }}" method="POST" onsubmit="return confirm('Hapus tanggal libur ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" style="background: #fee2e2; color: #dc2626; border: none; padding: 0.35rem 0.65rem; border-radius: 8px; cursor: pointer; font-size: 0.78rem; font-weight: 600;" title="Hapus">
                                    <i class="fa-solid fa-trash"></i> Hapus
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align: center; padding: 1.75rem; color: #94a3b8; font-style: italic;">
                        Tidak ada data hari libur nasional untuk filter Tahun {{ $selectedYear }}.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Edit Tanggal Weekend / Libur -->
<div class="modal-backdrop" id="editHolidayModal">
    <div class="modal-card">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.25rem;">
            <h3 style="font-size: 1.1rem; font-weight: 700; color: #0f172a;">
                <i class="fa-solid fa-pen-to-square" style="color: #7e22ce;"></i> Edit Tanggal Weekend / Libur
            </h3>
            <button type="button" onclick="closeEditHolidayModal()" style="background: #f1f5f9; color: #64748b; border: none; width: 32px; height: 32px; border-radius: 50%; cursor: pointer;">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="editHolidayForm" method="POST">
            @csrf
            @method('PUT')
            <div class="form-group">
                <label for="edit_date" class="form-label">Tanggal <span style="color: #dc2626;">*</span></label>
                <input type="date" id="edit_date" name="date" class="form-input" required>
            </div>
            <div class="form-group">
                <label for="edit_name" class="form-label">Keterangan <span style="color: #dc2626;">*</span></label>
                <input type="text" id="edit_name" name="name" class="form-input" required>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 0.65rem; margin-top: 1.25rem;">
                <button type="button" onclick="closeEditHolidayModal()" style="background: #f1f5f9; color: #475569; border: none; padding: 0.6rem 1.15rem; border-radius: 10px; font-weight: 600; cursor: pointer;">
                    Batal
                </button>
                <button type="submit" class="btn-submit" style="background-color: #7e22ce;">
                    <i class="fa-solid fa-check"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

@endsection

@section('scripts')
<script>
    function syncEndDateMin() {
        const startInput = document.getElementById('date');
        const endInput = document.getElementById('end_date');
        if (startInput && endInput && startInput.value) {
            endInput.min = startInput.value;
            if (endInput.value && endInput.value < startInput.value) {
                endInput.value = startInput.value;
            }
        }
    }

    function openEditHolidayModal(id, dateVal, nameVal) {
        const form = document.getElementById('editHolidayForm');
        form.action = '/admin/holidays/' + id;
        document.getElementById('edit_date').value = dateVal;
        document.getElementById('edit_name').value = nameVal;
        document.getElementById('editHolidayModal').classList.add('show');
    }

    function closeEditHolidayModal() {
        document.getElementById('editHolidayModal').classList.remove('show');
    }
</script>
@endsection

