<style>
  @media (max-width: 768px) {

    .table td,
    .table th {
      white-space: nowrap;
      /* Hindari teks meluber */
      font-size: 12px;
      /* Sesuaikan ukuran teks */
    }
    
    .btn {
      font-size: 10px;
      /* Sesuaikan ukuran tombol */
      padding: 5px 10px;
      /* Tambahkan ruang di tombol */
    }

    td p {
      margin: 0;
      font-size: 10px;
      /* Ukuran teks untuk layar kecil */
    }
  }

  @media (max-width: 576px) {
    .btn {
      display: block;
      width: 100%;
      margin-bottom: 5px;
      /* Jadikan tombol penuh di layar kecil */
    }
  }
</style>
<div class="container-fluid py-2">
  <div class="row">
    <div class="col-12">
      <div class="card my-4">
        <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
          <div class="bg-gradient-dark shadow-dark border-radius-lg pt-4 pb-3">
            <h6 class="text-white text-capitalize ps-3">Laporan Peminjaman</h6>
          </div>
        </div>
        <div class="card-body px-0 pb-2">
          <div class="table-responsive"> <!-- Membuat tabel scrollable -->
            <table class="table align-items-center mb-0">
              <thead>
                <tr>
                  <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">No</th>
                  <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Nama User</th>
                  <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Buku</th>
                  <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Tanggal Peminjaman</th>
                  <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Tanggal Pengembalian</th>
                  <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Status Peminjaman</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $i = 1;
                $query = mysqli_query($koneksi, "Select * from peminjaman left join user on peminjaman.id_user = user.id_user left join buku on peminjaman.id_buku = buku.id_buku");
                while ($data = mysqli_fetch_array($query)) {
                ?>
                  <tr>
                    <td>
                      <div class="d-flex px-2 py-1">
                        <div class="d-flex flex-column justify-content-center">
                          <h6 class="mb-0 text-sm ms-2"><?php echo $i++; ?></h6>
                        </div>
                      </div>
                    </td>
                    <td>
                      <p class="text-xs font-weight-bold mb-0 ms-3"><?php echo htmlspecialchars($data['nama'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                    </td>
                    <td>
                      <p class="text-xs font-weight-bold mb-0"><?php echo htmlspecialchars($data['judul'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                    </td>
                    <td>
                      <p class="text-xs font-weight-bold mb-0"><?php echo htmlspecialchars($data['tanggal_peminjaman'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                    </td>
                    <td>
                      <p class="text-xs font-weight-bold mb-0"><?php echo htmlspecialchars($data['tanggal_pengembalian'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                    </td>
                    <td>
                      <?php if($data['status_peminjaman'] == 'dikembalikan') {?>
                      <p class="text-xs font-weight-bold mb-0"><mark class="text-success"><?php echo htmlspecialchars($data['status_peminjaman'] ?? '', ENT_QUOTES, 'UTF-8'); ?></mark></p>
                      <?php } else { ?>
                        <p class="text-xs font-weight-bold mb-0"><mark class="text-dark"><?php echo htmlspecialchars($data['status_peminjaman'] ?? '', ENT_QUOTES, 'UTF-8'); ?></mark></p>
                        <?php } ?>
                    </td>
                  </tr>
                <?php } ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<a href="../pages/laporan/cetak_kembali.php" class="text-sm ms-2 btn btn-dark">Cetak data (dikembalikan)</a>
<a href="../pages/laporan/cetak_pinjam.php" class="text-sm ms-2 btn btn-outline-dark">Cetak data (dipinjam)</a>