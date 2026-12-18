<h2 align="center">Laporan Peminjaman Buku</h2>
<table border="1" cellspacing="0" cellpadding="5" width="100%">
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
                include '../../config/koneksi.php';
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
                        <p class="text-xs font-weight-bold mb-0"><mark class="text-danger"><?php echo htmlspecialchars($data['status_peminjaman'] ?? '', ENT_QUOTES, 'UTF-8'); ?></mark></p>
                        <?php } ?>
                    </td>
                  </tr>
                <?php } ?>
              </tbody>
            </table>
        <script>
            window.print();
            setTimeot(function() {
                window.close();
            }, 100);
        </script>