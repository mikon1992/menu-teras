<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1c1917; }
        h1 { font-size: 16px; margin-bottom: 4px; }
        .sub { color: #57534e; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #d6d3d1; padding: 6px 8px; text-align: left; }
        th { background-color: #f5f5f4; }
        .num { text-align: right; }
    </style>
</head>
<body>
    <h1>Analitik Penjualan — Menu Teras</h1>
    <div class="sub">
        Periode: <?php echo e($data['tanggal_mulai']); ?> s.d. <?php echo e($data['tanggal_selesai']); ?>

        | Tunai: <?php echo e($data['metode_bayar']['tunai_persen']); ?>% (<?php echo e($data['metode_bayar']['tunai_jumlah']); ?>)
        | Transfer: <?php echo e($data['metode_bayar']['transfer_persen']); ?>% (<?php echo e($data['metode_bayar']['transfer_jumlah']); ?>)
    </div>

    <table>
        <thead>
            <tr>
                <th>Menu Terlaris</th>
                <th class="num">Jumlah Terjual</th>
                <th class="num">Omzet</th>
            </tr>
        </thead>
        <tbody>
            <?php $__currentLoopData = $data['menu_terlaris']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td><?php echo e($m['nama_item']); ?></td>
                    <td class="num"><?php echo e($m['jumlah']); ?></td>
                    <td class="num">Rp <?php echo e(number_format($m['omzet'], 0, ',', '.')); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>
</body>
</html>
<?php /**PATH /var/www/html/tugas3/menu-teras/resources/views/laporan/pdf/analitik_penjualan.blade.php ENDPATH**/ ?>