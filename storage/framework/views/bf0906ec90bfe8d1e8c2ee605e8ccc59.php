<?php $__env->startSection('title'); ?> Preview Import Transaksi Masuk <?php $__env->stopSection(); ?>
<?php $__env->startSection('css'); ?>
    <style>
        .summary-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 0.5rem;
            margin-bottom: 1.5rem;
        }
        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        .summary-value {
            font-size: 1.5rem;
            font-weight: bold;
        }
        .table-preview {
            font-size: 0.9rem;
        }
    </style>
<?php $__env->stopSection(); ?>
<?php $__env->startSection('content'); ?>
<?php $__env->startComponent('components.breadcrumb'); ?>
    <?php $__env->slot('li_1'); ?> Transaksi <?php $__env->endSlot(); ?>
    <?php $__env->slot('li_2'); ?> <a href="<?php echo e(route('transaksi.masuk.create')); ?>">Transaksi Masuk</a> <?php $__env->endSlot(); ?>
    <?php $__env->slot('title'); ?> Preview Import Transaksi Masuk <?php $__env->endSlot(); ?>
<?php echo $__env->renderComponent(); ?>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title mb-4">
                    <i class="ri-eye-line me-2"></i>Preview Data Import
                </h4>

                <!-- Info Transaksi -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card border-primary">
                            <div class="card-body">
                                <h6 class="text-primary mb-3">
                                    <i class="ri-information-line me-1"></i>Informasi Transaksi
                                </h6>
                                <table class="table table-sm mb-0">
                                    <tr>
                                        <td width="40%"><strong>Tanggal Masuk:</strong></td>
                                        <td><?php echo e(\Carbon\Carbon::parse($tanggalMasuk)->format('d F Y')); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>No. Referensi:</strong></td>
                                        <td><span class="badge bg-info"><?php echo e($referensi); ?></span></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card border-success">
                            <div class="card-body">
                                <h6 class="text-success mb-3">
                                    <i class="ri-bar-chart-box-line me-1"></i>Ringkasan Import
                                </h6>
                                <table class="table table-sm mb-0">
                                    <tr>
                                        <td width="40%"><strong>Total Item:</strong></td>
                                        <td><span class="badge bg-primary"><?php echo e(count($data)); ?> Item</span></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Total Quantity:</strong></td>
                                        <td><span class="badge bg-success"><?php echo e(number_format($totalQty)); ?> Unit</span></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Total Nilai:</strong></td>
                                        <td><span class="badge bg-danger">Rp <?php echo e(number_format($totalNilai, 0, ',', '.')); ?></span></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Alert -->
                <div class="alert alert-warning" role="alert">
                    <i class="ri-alert-line me-2"></i>
                    <strong>Perhatian!</strong> Periksa data di bawah ini dengan teliti. Setelah diproses, stok akan langsung bertambah dan data tercatat ke sistem.
                </div>

                <!-- Data Table -->
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-preview align-middle">
                        <thead class="table-light">
                            <tr>
                                <th width="5%" class="text-center">No</th>
                                <th width="10%">Kode Obat</th>
                                <th width="25%">Nama Obat</th>
                                <th width="8%">Satuan</th>
                                <th width="12%">Nomor Batch</th>
                                <th width="10%" class="text-center">Tanggal ED</th>
                                <th width="8%" class="text-center">Jumlah</th>
                                <th width="12%" class="text-end">Harga/Unit</th>
                                <th width="10%" class="text-end">Total Nilai</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__currentLoopData = $data; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr>
                                    <td class="text-center"><?php echo e($index + 1); ?></td>
                                    <td><strong><?php echo e($item['kode_obat']); ?></strong></td>
                                    <td><?php echo e($item['nama_obat']); ?></td>
                                    <td><?php echo e($item['satuan']); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo e($item['nomor_batch']); ?></span></td>
                                    <td class="text-center">
                                        <small><?php echo e(\Carbon\Carbon::parse($item['tanggal_ed'])->format('d M Y')); ?></small>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-success"><?php echo e(number_format($item['jumlah_unit'])); ?></span>
                                    </td>
                                    <td class="text-end">
                                        <small>Rp <?php echo e(number_format($item['harga_beli_per_satuan'], 0, ',', '.')); ?></small>
                                    </td>
                                    <td class="text-end">
                                        <strong>Rp <?php echo e(number_format($item['total_hpp'], 0, ',', '.')); ?></strong>
                                    </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="6" class="text-end">Total:</th>
                                <th class="text-center">
                                    <span class="badge bg-primary"><?php echo e(number_format($totalQty)); ?></span>
                                </th>
                                <th></th>
                                <th class="text-end">
                                    <strong class="text-danger">Rp <?php echo e(number_format($totalNilai, 0, ',', '.')); ?></strong>
                                </th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Action Buttons -->
                <div class="d-flex justify-content-between mt-4">
                    <a href="<?php echo e(route('transaksi.masuk.import')); ?>" class="btn btn-light btn-lg">
                        <i class="ri-arrow-left-line me-1"></i>Kembali
                    </a>
                    
                    <form method="POST" action="<?php echo e(route('transaksi.masuk.processImport')); ?>" id="formProcess">
                        <?php echo csrf_field(); ?>
                        <!-- Pass data via hidden fields instead of session -->
                        <input type="hidden" name="encoded_data" value="<?php echo e($encodedData); ?>">
                        <input type="hidden" name="tanggal_masuk" value="<?php echo e($tanggalMasuk); ?>">
                        <input type="hidden" name="referensi" value="<?php echo e($referensi); ?>">
                        
                        <button type="submit" class="btn btn-success btn-lg" id="btnProcess">
                            <i class="ri-check-double-line me-1"></i>Proses Import (<?php echo e(count($data)); ?> Item)
                        </button>
                    </form>
                </div>

            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('script'); ?>
<script>
    // Confirm before process
    document.getElementById('formProcess').addEventListener('submit', function(e) {
        const confirmed = confirm('Apakah Anda yakin ingin memproses <?php echo e(count($data)); ?> item ini?\n\nTotal Nilai: Rp <?php echo e(number_format($totalNilai, 0, ',', '.')); ?>\n\nData tidak dapat dibatalkan setelah diproses.');
        
        if (!confirmed) {
            e.preventDefault();
            return false;
        }
        
        // Disable button to prevent double submit
        document.getElementById('btnProcess').disabled = true;
        document.getElementById('btnProcess').innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Memproses...';
    });
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/toni/Apps/laravel/perpetual-report-system/resources/views/transaksi/masuk/preview-import.blade.php ENDPATH**/ ?>