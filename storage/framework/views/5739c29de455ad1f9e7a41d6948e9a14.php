<?php $__env->startSection('title'); ?> Preview Import Stock Opname <?php $__env->stopSection(); ?>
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
        .badge-loss {
            background-color: #dc3545;
        }
        .badge-match {
            background-color: #28a745;
        }
    </style>
<?php $__env->stopSection(); ?>
<?php $__env->startSection('content'); ?>
<?php $__env->startComponent('components.breadcrumb'); ?>
    <?php $__env->slot('li_1'); ?> Transaksi <?php $__env->endSlot(); ?>
    <?php $__env->slot('li_2'); ?> <a href="<?php echo e(route('transaksi.stock-opname.index')); ?>">Riwayat Input Sisa Stock</a> <?php $__env->endSlot(); ?>
    <?php $__env->slot('title'); ?> Preview Import Stock Opname <?php $__env->endSlot(); ?>
<?php echo $__env->renderComponent(); ?>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title mb-4">
                    <i class="ri-eye-line me-2"></i>Preview Data Import - Periode <?php echo e($periodeName); ?>

                </h4>

                <!-- Summary Card -->
                <div class="summary-card">
                    <h5 class="mb-3">
                        <i class="ri-information-line me-2"></i>Ringkasan Import
                    </h5>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="summary-item">
                                <span>Total Obat:</span>
                                <span class="summary-value"><?php echo e(count($data)); ?></span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="summary-item">
                                <span>Total Selisih:</span>
                                <span class="summary-value">
                                    <?php echo e(array_sum(array_column($data, 'selisih'))); ?>

                                </span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="summary-item">
                                <span>Obat Loss:</span>
                                <span class="summary-value text-warning">
                                    <?php echo e(count(array_filter($data, fn($item) => $item['selisih'] < 0))); ?>

                                </span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="summary-item">
                                <span>Obat Match:</span>
                                <span class="summary-value">
                                    <?php echo e(count(array_filter($data, fn($item) => $item['selisih'] == 0))); ?>

                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Alert -->
                <div class="alert alert-warning" role="alert">
                    <i class="ri-alert-line me-2"></i>
                    <strong>Perhatian!</strong> Periksa data di bawah ini dengan teliti. Setelah diproses, data akan langsung tercatat ke sistem dan mengubah stok.
                </div>

                <!-- Data Table -->
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-preview align-middle">
                        <thead class="table-light">
                            <tr>
                                <th width="5%" class="text-center">No</th>
                                <th width="10%">Kode Obat</th>
                                <th width="25%">Nama Obat</th>
                                <th width="10%" class="text-center">Stok Sistem</th>
                                <th width="10%" class="text-center">Stok Fisik</th>
                                <th width="10%" class="text-center">Selisih</th>
                                <th width="10%" class="text-center">Status</th>
                                <th width="20%">Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__currentLoopData = $data; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr>
                                    <td class="text-center"><?php echo e($index + 1); ?></td>
                                    <td><strong><?php echo e($item['kode_obat']); ?></strong></td>
                                    <td><?php echo e($item['nama_obat']); ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-info"><?php echo e($item['stok_tercatat_sistem']); ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-primary"><?php echo e($item['stok_fisik']); ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?php echo e($item['selisih'] < 0 ? 'bg-danger' : ($item['selisih'] > 0 ? 'bg-success' : 'bg-secondary')); ?>">
                                            <?php echo e($item['selisih'] > 0 ? '+' : ''); ?><?php echo e($item['selisih']); ?>

                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <?php if($item['selisih'] < 0): ?>
                                            <span class="badge badge-loss">
                                                <i class="ri-arrow-down-line"></i> Loss
                                            </span>
                                        <?php elseif($item['selisih'] == 0): ?>
                                            <span class="badge badge-match">
                                                <i class="ri-check-line"></i> Match
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-warning">
                                                <i class="ri-arrow-up-line"></i> Surplus
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td><small><?php echo e($item['catatan']); ?></small></td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="3" class="text-end">Total:</th>
                                <th class="text-center">
                                    <?php echo e(array_sum(array_column($data, 'stok_tercatat_sistem'))); ?>

                                </th>
                                <th class="text-center">
                                    <?php echo e(array_sum(array_column($data, 'stok_fisik'))); ?>

                                </th>
                                <th class="text-center">
                                    <strong class="<?php echo e(array_sum(array_column($data, 'selisih')) < 0 ? 'text-danger' : 'text-success'); ?>">
                                        <?php echo e(array_sum(array_column($data, 'selisih'))); ?>

                                    </strong>
                                </th>
                                <th colspan="2"></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Action Buttons -->
                <div class="d-flex justify-content-between mt-4">
                    <a href="<?php echo e(route('transaksi.stock-opname.import')); ?>" class="btn btn-light btn-lg">
                        <i class="ri-arrow-left-line me-1"></i>Kembali
                    </a>
                    
                    <form method="POST" action="<?php echo e(route('transaksi.stock-opname.processImport')); ?>" style="display: inline;">
                        <?php echo csrf_field(); ?>
                        <!-- Pass data via hidden fields instead of session -->
                        <input type="hidden" name="encoded_data" value="<?php echo e($encodedData); ?>">
                        <input type="hidden" name="periode" value="<?php echo e($periode); ?>">
                        
                        <button type="submit" class="btn btn-success btn-lg" onclick="return confirm('Apakah Anda yakin ingin memproses <?php echo e(count($data)); ?> obat ini? Data tidak dapat dibatalkan setelah diproses.')">
                            <i class="ri-check-double-line me-1"></i>Proses Import (<?php echo e(count($data)); ?> Obat)
                        </button>
                    </form>
                </div>

            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/toni/Apps/laravel/perpetual-report-system/resources/views/transaksi/stock-opname/preview-import.blade.php ENDPATH**/ ?>