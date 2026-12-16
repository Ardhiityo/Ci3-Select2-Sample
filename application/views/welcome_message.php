<!DOCTYPE html>
<html lang="id">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Data Produk</title>
	<meta name="csrf-name" content="<?= $this->security->get_csrf_token_name(); ?>">
	<meta name="csrf-hash" content="<?= $this->security->get_csrf_hash(); ?>">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdn.datatables.net/2.3.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
	<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
</head>

<body>

	<div class="container py-5">
		<div class="d-flex justify-content-between mb-4">
			<h3>Data Produk</h3>
			<button class="btn btn-primary" id="btnAdd">
				Tambah Produk
			</button>
		</div>

		<div class="table-responsive">
			<table id="productsTable" class="table table-striped table-bordered w-100">
				<thead>
					<tr>
						<th>ID</th>
						<th>Nama Produk</th>
						<th>Kategori</th>
						<th width="150">Aksi</th>
					</tr>
				</thead>
			</table>
		</div>
	</div>

	<!-- Modal Form -->
	<div class="modal fade" id="productModal" tabindex="-1">
		<div class="modal-dialog">
			<div class="modal-content">
				<form id="productForm">
					<div class="modal-header">
						<h5 class="modal-title" id="modalTitle">
							Tambah Produk
						</h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal">
						</button>
					</div>

					<div class="modal-body">
						<input type="hidden" id="product_id">
						<div class="mb-3">
							<label class="form-label">Nama Produk</label>
							<input type="text" name="nama_product" id="name" class="form-control" required>
						</div>
						<div class="mb-3">
							<label class="form-label">Kategori</label>
							<select name="category_id" id="category_id" class="form-select" required>
								<option value=""></option>
							</select>
						</div>
						<div id="formError" class="alert alert-danger d-none">
						</div>
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
							Batal
						</button>
						<button type="submit" class="btn btn-primary" id="btnSave">
							Simpan
						</button>
					</div>
				</form>
			</div>
		</div>
	</div>

	<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
	<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
	<script src="https://cdn.datatables.net/2.3.5/js/dataTables.min.js"></script>
	<script src="https://cdn.datatables.net/2.3.5/js/dataTables.bootstrap5.min.js"></script>
	<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
	<script>
		$(document).ready(function () {

			const csrfName = $('meta[name="csrf-name"]').attr('content');
			const csrfHash = $('meta[name="csrf-hash"]').attr('content');

			const modal = new bootstrap.Modal(
				document.getElementById('productModal')
			);

			// DataTables
			const table = new DataTable('#productsTable', {
				processing: true,
				serverSide: true,
				ajax: {
					url: "<?= site_url('products/datatable'); ?>",
					type: "POST",
					data: function (d) {
						d[csrfName] = csrfHash;
					}
				},

				columns: [
					{
						data: 'id'
					},
					{
						data: 'nama_product'
					},
					{
						data: 'nama_category'
					},
					{
						data: null,
						orderable: false,
						searchable: false,
						render: function (data, type, row) {
							return `
						<button class="btn btn-sm btn-warning btnEdit"
								data-id="${row.id}">
							Edit
						</button>

						<button class="btn btn-sm btn-danger btnDelete"
								data-id="${row.id}">
							Hapus
						</button>
					`;
						}
					}
				],

				order: [[0, 'desc']],
				pageLength: 10,
				lengthMenu: [10, 25, 50, 100],
				language: {
					search: "Cari:",
					searchPlaceholder: "Cari semua kolom...",
					lengthMenu: "Tampilkan _MENU_ data",
					info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
					infoEmpty: "Tidak ada data",
					zeroRecords: "Data tidak ditemukan",
					processing: "Memuat data...",
					paginate: {
						previous: "Sebelumnya",
						next: "Selanjutnya"
					}
				}
			});

			// Tambah Produk
			$('#btnAdd').on('click', function () {
				$('#productForm')[0].reset();
				$('#product_id').val('');
				$('#modalTitle').text('Tambah Produk');
				$('#formError').addClass('d-none').empty();
				modal.show();
			});


			// Simpan Produk
			$('#productForm').on('submit', function (e) {
				e.preventDefault();
				const id = $('#product_id').val();
				const url = id
					? "<?= site_url('products/update/'); ?>" + id
					: "<?= site_url('products/store'); ?>";
				const formData = $(this).serializeArray();
				formData.push({
					name: csrfName,
					value: csrfHash
				});
				$('#btnSave').prop('disabled', true);
				$.ajax({
					url: url,
					type: 'POST',
					data: $.param(formData),
					dataType: 'json',
					success: function (response) {
						alert(response.message);
						modal.hide();
						table.ajax.reload(null, false);
					},
					error: function (xhr) {
						const response = xhr.responseJSON;
						$('#formError')
							.removeClass('d-none')
							.html(
								response?.message || 'Terjadi kesalahan.'
							);
					},
					complete: function () {
						$('#btnSave').prop('disabled', false);
					}
				});
			});


			// Edit Produk
			$('#productsTable').on('click', '.btnEdit', function () {
				const row = table.row(
					$(this).closest('tr')
				).data();
				$('#product_id').val(row.id);
				$('#name').val(row.nama_product);
				$('#category_id')
					.empty()
					.append(new Option(
						row.nama_category,
						row.category_id
					))
					.trigger('change');
				$('#modalTitle').text('Edit Produk');
				$('#formError').addClass('d-none').empty();
				modal.show();
			});


			// Hapus Produk
			$('#productsTable').on('click', '.btnDelete', function () {
				const id = $(this).data('id');
				if (!confirm('Yakin ingin menghapus produk ini?')) {
					return;
				}
				const data = {};
				data[csrfName] = csrfHash;
				$.ajax({
					url: "<?= site_url('products/delete/'); ?>" + id,
					type: 'POST',
					data: data,
					dataType: 'json',
					success: function (response) {
						alert(response.message);
						table.ajax.reload(null, false);
					},
					error: function (xhr) {
						alert(
							xhr.responseJSON?.message ||
							'Gagal menghapus produk.'
						);
					}
				});
			});

			$('#category_id').select2({
				placeholder: 'Cari kategori...',
				allowClear: true,
				width: '100%',
				dropdownParent: $('#productModal'),
				minimumInputLength: 0,
				ajax: {
					url: "<?= site_url('products/search_categories'); ?>",
					type: 'GET',
					dataType: 'json',
					delay: 300,
					data: function (params) {
						return {
							q: params.term || '',
							page: params.page || 1
						};
					},
					processResults: function (response) {
						return response;
					},
					cache: true
				}
			});
		});
	</script>

</body>

</html>