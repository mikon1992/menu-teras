<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1c1917; }
        h1 { font-size: 16px; margin-bottom: 4px; }
        .sub { color: #57534e; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d6d3d1; padding: 5px 6px; text-align: left; }
        th { background-color: #f5f5f4; }
        .num { text-align: right; }
    </style>
</head>
<body>
    <h1>Laporan Arus Kas — Menu Teras</h1>
    <div class="sub">Periode: <?php echo e($data['tanggal_mulai']); ?> s.d. <?php echo e($data['tanggal_selesai']); ?></div>

    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th class="num">Laci Awal</th>
                <th class="num">Laci Masuk</th>
                <th class="num">Laci Keluar</th>
                <th class="num">Laci Akhir</th>
                <th class="num">Bank Awal</th>
                <th class="num">Bank Masuk</th>
                <th class="num">Bank Keluar</th>
                <th class="num">Bank Akhir</th>
            </tr>
        </thead>
        <tbody>
            <?php $__currentLoopData = $data['baris']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td><?php echo e($b['tanggal']); ?></td>
                    <td class="num">Rp <?php echo e(number_format($b['laci_awal'], 0, ',', '.')); ?></td>
                    <td class="num">Rp <?php echo e(number_format($b['laci_masuk'], 0, ',', '.')); ?></td>
                    <td class="num">Rp <?php echo e(number_format($b['laci_keluar'], 0, ',', '.')); ?></td>
                    <td class="num">Rp <?php echo e(number_format($b['laci_akhir'], 0, ',', '.')); ?></td>
                    <td class="num">Rp <?php echo e(number_format($b['bank_awal'], 0, ',', '.')); ?></td>
                    <td class="num">Rp <?php echo e(number_format($b['bank_masuk'], 0, ',', '.')); ?></td>
                    <td class="num">Rp <?php echo e(number_format($b['bank_keluar'], 0, ',', '.')); ?></td>
                    <td class="num">Rp <?php echo e(number_format($b['bank_akhir'], 0, ',', '.')); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>
</body>
</html>
<?php /**PATH /var/www/html/tugas3/menu-teras/resources/views/laporan/pdf/arus_kas.blade.php ENDPATH**/ ?>