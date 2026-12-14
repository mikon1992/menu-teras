<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1c1917; }
        h1 { font-size: 16px; margin-bottom: 4px; }
        .sub { color: #57534e; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #d6d3d1; padding: 6px 8px; text-align: left; }
        th { background-color: #f5f5f4; }
        .num { text-align: right; }
    </style>
</head>
<body>
    <h1>Laporan Laba-Rugi — Menu Teras</h1>
    <div class="sub">
        Periode: {{ $data['tanggal_mulai'] }} s.d. {{ $data['tanggal_selesai'] }} ({{ $data['jumlah_hari'] }} hari)
        | Pembanding: {{ $data['sebelum_mulai'] }} s.d. {{ $data['sebelum_selesai'] }}
    </div>

    <table>
        <thead>
            <tr>
                <th>Komponen</th>
                <th class="num">Periode Ini</th>
                <th class="num">Periode Sebelumnya</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Pendapatan (Pesanan Lunas)</td>
                <td class="num">Rp {{ number_format($data['periode_ini']['pendapatan'], 0, ',', '.') }}</td>
                <td class="num">Rp {{ number_format($data['periode_sebelum']['pendapatan'], 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>HPP (Resep x Bahan)</td>
                <td class="num">Rp {{ number_format($data['periode_ini']['hpp'], 0, ',', '.') }}</td>
                <td class="num">Rp {{ number_format($data['periode_sebelum']['hpp'], 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Pengeluaran Operasional</td>
                <td class="num">Rp {{ number_format($data['periode_ini']['pengeluaran'], 0, ',', '.') }}</td>
                <td class="num">Rp {{ number_format($data['periode_sebelum']['pengeluaran'], 0, ',', '.') }}</td>
            </tr>
            <tr>
                <th>Laba Bersih</th>
                <th class="num">Rp {{ number_format($data['periode_ini']['laba_bersih'], 0, ',', '.') }}</th>
                <th class="num">Rp {{ number_format($data['periode_sebelum']['laba_bersih'], 0, ',', '.') }}</th>
            </tr>
        </tbody>
    </table>

    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th class="num">Pendapatan</th>
                <th class="num">HPP</th>
                <th class="num">Pengeluaran</th>
                <th class="num">Laba Bersih</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data['harian'] as $baris)
                <tr>
                    <td>{{ $baris['tanggal'] }}</td>
                    <td class="num">Rp {{ number_format($baris['pendapatan'], 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format($baris['hpp'], 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format($baris['pengeluaran'], 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format($baris['laba_bersih'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
