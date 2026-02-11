<?php $__env->startSection('title'); ?> Import Stock Opname dari Excel <?php $__env->stopSection(); ?>
<?php $__env->startSection('css'); ?>
    <style>
        .info-box {
            background-color: #f0f9ff;
            border-left: 4px solid #3b82f6;
            padding: 1rem;
            margin-bottom: 1rem;
        }
        .error-box {
            background-color: #fef2f2;
            border-left: 4px solid #ef4444;
            padding: 1rem;
            margin-bottom: 1rem;
        }
        .error-item {
            margin-bottom: 0.5rem;
        }
    </style>
<?php $__env->stopSection(); ?>
<?php $__env->startSection('content'); ?>
<?php $__env->startComponent('components.breadcrumb'); ?>
    <?php $__env->slot('li_1'); ?> Transaksi <?php $__env->endSlot(); ?>
    <?php $__env->slot('li_2'); ?> <a href="<?php echo e(route('transaksi.stock-opname.index')); ?>">Riwayat Input Sisa Stock</a> <?php $__env->endSlot(); ?>
    <?php $__env->slot('title'); ?> Import Stock Opname dari Excel <?php $__env->endSlot(); ?>
<?php echo $__env->renderComponent(); ?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title mb-4">
                    <i class="ri-file-excel-2-line me-2"></i>Import Stock Opname dari Excel
                </h4>

                <!-- Info Box -->
                <div class="info-box">
                    <h6 class="mb-2"><i class="ri-information-line me-1"></i>Petunjuk Import:</h6>
                    <ol class="mb-0" style="padding-left: 1.2rem;">
                        <li>Pilih periode stock opname</li>
                        <li>Download template Excel yang sudah berisi daftar obat</li>
                        <li>Isi kolom <strong>"Stok Fisik"</strong> sesuai hasil perhitungan fisik</li>
                        <li>Upload file Excel yang sudah diisi</li>
                        <li>Preview data sebelum diproses</li>
                    </ol>
                </div>

                <?php if(session('error')): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="ri-error-warning-line me-2"></i><?php echo e(session('error')); ?>

                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if(session('import_errors')): ?>
                    <div class="error-box">
                        <h6 class="text-danger mb-2">
                            <i class="ri-error-warning-line me-1"></i>Error pada File Excel:
                        </h6>
                        <div style="max-height: 300px; overflow-y: auto;">
                            <?php $__currentLoopData = session('import_errors'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div class="error-item">
                                    <strong>Baris <?php echo e($error['row']); ?></strong> (Kode: <?php echo e($error['kode_obat']); ?>):
                                    <ul class="mb-1" style="padding-left: 1.2rem;">
                                        <?php $__currentLoopData = $error['errors']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $msg): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <li><?php echo e($msg); ?></li>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </ul>
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?php echo e(route('transaksi.stock-opname.previewImport')); ?>" enctype="multipart/form-data">
                    <?php echo csrf_field(); ?>
                    
                    <!-- Pilih Periode -->
                    <div class="mb-4">
                        <label for="periode" class="form-label">
                            Periode Stock Opname <span class="text-danger">*</span>
                        </label>
                        <select name="periode" id="periode" class="form-select <?php $__errorArgs = ['periode'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" required>
                            <option value="">-- Pilih Bulan & Tahun --</option>
                            <?php $__currentLoopData = $bulanTahun; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $period): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($period['value']); ?>" 
                                        <?php if(old('periode') == $period['value']): ?> selected <?php endif; ?>>
                                    <?php echo e($period['label']); ?>

                                    <?php if($period['is_fully_done']): ?>
                                        (SELESAI PENUH)
                                    <?php elseif($period['is_done']): ?>
                                        (SUDAH DIKERJAKAN SEBAGIAN)
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <?php $__errorArgs = ['periode'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                            <div class="invalid-feedback"><?php echo e($message); ?></div>
                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        <div class="form-text">
                            <i class="ri-information-line"></i> Pilih periode untuk melihat obat yang perlu di-SO
                        </div>
                    </div>

                    <!-- Download Template -->
                    <div class="mb-4">
                        <label class="form-label">Download Template Excel</label>
                        <div class="d-grid">
                            <button type="button" id="btnDownloadTemplate" class="btn btn-success" disabled>
                                <i class="ri-download-2-line me-1"></i>Download Template Excel
                            </button>
                        </div>
                        <div class="form-text">
                            Template berisi daftar obat yang belum di-SO pada periode tersebut
                        </div>
                    </div>

                    <hr>

                    <!-- Upload File -->
                    <div class="mb-4">
                        <label for="file" class="form-label">
                            Upload File Excel <span class="text-danger">*</span>
                        </label>
                        <input type="file" 
                               name="file" 
                               id="file" 
                               class="form-control <?php $__errorArgs = ['file'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" 
                               accept=".xlsx,.xls" 
                               required>
                        <?php $__errorArgs = ['file'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                            <div class="invalid-feedback"><?php echo e($message); ?></div>
                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        <div class="form-text">
                            Format: .xlsx atau .xls, Maksimal 5MB
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex justify-content-between mt-4">
                        <a href="<?php echo e(route('transaksi.stock-opname.index')); ?>" class="btn btn-light">
                            <i class="ri-arrow-left-line me-1"></i>Kembali
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="ri-eye-line me-1"></i>Preview Data
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('script'); ?>
<script src="<?php echo e(URL::asset('build/js/app.js')); ?>"></script>
<script>
    // Enable download button when periode is selected
    document.getElementById('periode').addEventListener('change', function() {
        const periode = this.value;
        const btnDownload = document.getElementById('btnDownloadTemplate');
        
        if (periode) {
            btnDownload.disabled = false;
            btnDownload.onclick = function() {
                window.location.href = '<?php echo e(route("transaksi.stock-opname.downloadTemplate")); ?>?periode=' + periode;
            };
        } else {
            btnDownload.disabled = true;
        }
    });

    // Auto-trigger download button if periode already selected (from old input)
    window.addEventListener('DOMContentLoaded', function() {
        const periode = document.getElementById('periode').value;
        if (periode) {
            document.getElementById('periode').dispatchEvent(new Event('change'));
        }
    });
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/toni/Apps/laravel/perpetual-report-system/resources/views/transaksi/stock-opname/import.blade.php ENDPATH**/ ?>