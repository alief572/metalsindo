<div class="box box-primary">
	<div class="box-body">
		<div class="callout callout-info">
			<p><b>Langkah upload:</b></p>
			<ol style="margin-bottom:0; padding-left:18px;">
				<li>Download template, lalu isi sheet <b>DATA_ASSET</b> mulai baris 2.</li>
				<li>Kolom pilihan diisi dari dropdown. Cost Center harus milik Department yang dipilih.</li>
				<li>Semua baris dicek dulu. Jika ada satu baris salah, tidak ada data yang disimpan.</li>
				<li>Hasil upload sama dengan Tambah Asset: Qty N membuat N kode asset beserta jadwal penyusutannya. Foto tidak bisa lewat Excel.</li>
			</ol>
		</div>

		<div class="form-group row">
			<label class="label-control col-sm-2"><b>File Excel <span class="text-red">*</span></b></label>
			<div class="col-sm-6">
				<input type="file" id="file_excel" class="form-control input-md" accept=".xls,.xlsx,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
				<small class="text-muted">Format .xls / .xlsx, maksimal 5 MB, maksimal 500 baris.</small>
			</div>
			<div class="col-sm-4">
				<a href="<?= site_url('asset/download_template_upload'); ?>" class="btn btn-md btn-warning">
					<i class="fa fa-download"></i> Download Template
				</a>
				<button type="button" id="btn-upload-excel" class="btn btn-md btn-primary">
					<i class="fa fa-upload"></i> Upload
				</button>
			</div>
		</div>

		<div id="upload-result"></div>
	</div>
</div>
