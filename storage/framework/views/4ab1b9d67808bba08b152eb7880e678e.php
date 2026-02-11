<?php $__env->startSection('title'); ?> Import Transaksi Masuk dari Excel <?php $__env->stopSection(); ?>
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
    <?php $__env->slot('li_2'); ?> <a href="<?php echo e(route('transaksi.masuk.create')); ?>">Transaksi Masuk</a> <?php $__env->endSlot(); ?>
    <?php $__env->slot('title'); ?> Import Transaksi Masuk dari Excel <?php $__env->endSlot(); ?>
<?php echo $__env->renderComponent(); ?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title mb-4">
                    <i class="ri-file-excel-2-line me-2"></i>Import Transaksi Masuk dari Excel
                </h4>

                <!-- Info Box -->
                <div class="info-box">
                    <h6 class="mb-2"><i class="ri-information-line me-1"></i>Petunjuk Import:</h6>
                    <ol class="mb-0" style="padding-left: 1.2rem;">
                        <li>Download template Excel</li>
                        <li>Isi kolom yang berwarna <span class="badge bg-warning text-dark">kuning</span>:
                            <ul>
                                <li><strong>Nomor Batch</strong> - Nomor batch dari supplier</li>
                                <li><strong>Tanggal ED</strong> - Format: YYYY-MM-DD (contoh: 2027-12-31)</li>
                                <li><strong>Jumlah</strong> - Jumlah unit yang diterima</li>
                                <li><strong>Harga per Unit</strong> - Harga beli per satuan terkecil</li>
                            </ul>
                        </li>
                        <li>Input tanggal masuk dan nomor referensi (faktur/DO)</li>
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
                                    <strong>Baris <?php echo e($error['row']); ?></strong> (Kode: <?php echo e($error['kode_obat']); ?>, Batch: <?php echo e($error['batch']); ?>):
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

                <form method="POST" action="<?php echo e(route('transaksi.masuk.previewImport')); ?>" enctype="multipart/form-data">
                    <?php echo csrf_field(); ?>
                    
                    <div class="row mb-4">
                        <!-- Tanggal Masuk -->
                        <div class="col-md-6">
                            <label for="tanggal_masuk" class="form-label">
                                Tanggal Masuk <span class="text-danger">*</span>
                            </label>
                            <input type="date" 
                                   name="tanggal_masuk" 
                                   id="tanggal_masuk" 
                                   class="form-control <?php $__errorArgs = ['tanggal_masuk'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                   value="<?php echo e(old('tanggal_masuk', date('Y-m-d'))); ?>"
                                   required>
                            <?php $__errorArgs = ['tanggal_masuk'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <div class="invalid-feedback"><?php echo e($message); ?></div>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>

                        <!-- Nomor Referensi -->
                        <div class="col-md-6">
                            <label for="referensi" class="form-label">
                                Nomor Referensi (Faktur/DO) <span class="text-danger">*</span>
                            </label>
                            <input type="text" 
                                   name="referensi" 
                                   id="referensi" 
                                   class="form-control <?php $__errorArgs = ['referensi'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                   value="<?php echo e(old('referensi')); ?>"
                                   placeholder="Contoh: FAK-2026-001"
                                   required>
                            <?php $__errorArgs = ['referensi'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <div class="invalid-feedback"><?php echo e($message); ?></div>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                    </div>

                    <!-- Download Template -->
                    <div class="mb-4">
                        <label class="form-label">Download Template Excel</label>
                        <div class="d-grid">
                            <a href="<?php echo e(route('transaksi.masuk.downloadTemplate')); ?>" class="btn btn-success">
                                <i class="ri-download-2-line me-1"></i>Download Template Excel
                            </a>
                        </div>
                        <div class="form-text">
                            Template berisi daftar obat dengan kolom yang perlu diisi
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
                        <a href="<?php echo e(route('transaksi.masuk.create')); ?>" class="btn btn-light">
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
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/toni/Apps/laravel/perpetual-report-system/resources/views/transaksi/masuk/import.blade.php ENDPATH**/ ?>