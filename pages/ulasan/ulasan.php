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
            <h6 class="text-white text-capitalize ps-3">Daftar Ulasan</h6>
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
                  <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Ulasan</th>
                  <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Rating</th>
                  <?php if ($_SESSION['user']['level'] != 'admin') { ?>
                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2"></th>
                  <?php } ?>
                  <?php if ($_SESSION['user']['level'] != 'peminjam') { ?>
                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Aksi</th>
                  <?php } ?>
                </tr>
              </thead>
              <tbody>
                <?php
                $i = 1;
                $query = mysqli_query($koneksi, "Select * from ulasan left join user on ulasan.id_user = user.id_user left join buku on ulasan.id_buku = buku.id_buku");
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
                      <p class="text-xs font-weight-bold mb-0"><?php echo htmlspecialchars($data['ulasan'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                    </td>
                    <td>
                      <p class="text-xs font-weight-bold mb-0"><?php echo htmlspecialchars($data['rating'] ?? '', ENT_QUOTES, 'UTF-8'); ?>☆</p>
                    </td>
                    <td class="text-weight">
                      <?php if ($_SESSION['user']['level'] != 'peminjam') { ?>
                        <a
                          class="btn btn-outline-dark text-xs font-weight-bold py-2"
                          href="../pages/index.php?page=ulasan_ubah&&id=<?php echo htmlspecialchars($data['id_ulasan'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                          Ubah
                        </a>
                        <a
                          href="javascript:void(0);"
                          class="btn btn-outline-danger text-xs font-weight-bold py-2 delete-ula"
                          data-url="../pages/index.php?page=ulasan_hapus&&id=<?php echo htmlspecialchars($data['id_ulasan'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                          data-ulasan="<?php echo htmlspecialchars($data['judul'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                          data-ulasan1="<?php echo htmlspecialchars($data['nama'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                          Hapus
                        </a>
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
<script>
  document.addEventListener("DOMContentLoaded", function() {
    // Tangkap semua tombol dengan kelas `delete-book`
    const deleteButtons = document.querySelectorAll(".delete-ula");

    deleteButtons.forEach((button) => {
      button.addEventListener("click", function() {
        // Ambil data dari atribut tombol
        const orang = this.getAttribute("data-ulasan1");
        const buku = this.getAttribute("data-ulasan"); // Ambil judul buku
        const url = this.getAttribute("data-url");

        // SweetAlert dialog responsif
        const swalWithBootstrapButtons = Swal.mixin({
          customClass: {
            confirmButton: "btn btn-success me-2", // Tambahkan jarak antar tombol
            cancelButton: "btn btn-danger"
          },
          buttonsStyling: false,
          width: window.innerWidth < 768 ? "90%" : "40%", // Lebar responsif
          padding: "2rem", // Sesuaikan padding untuk ruang lebih nyaman
        });

        swalWithBootstrapButtons
          .fire({
            title: "Apakah Anda yakin?",
            text: `Ulasan tentang, (${buku}) ini oleh (${orang}) akan dihapus!`,
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Ya, hapus!",
            cancelButtonText: "Batal",
            reverseButtons: true,
          })
          .then((result) => {
            if (result.isConfirmed) {
              // Redirect ke URL penghapusan
              window.location.href = url;
            } else if (result.dismiss === Swal.DismissReason.cancel) {
              swalWithBootstrapButtons.fire({
                title: "Dibatalkan",
                text: "Data buku aman ❤",
                icon: "error",
              });
            }
          });
      });
    });
  });
</script>
<?php if ($_SESSION['user']['level'] != 'admin') { ?>
  <a href="../pages/index.php?page=ulasan_tambah" class="ms-2 btn btn-dark">+ Tambah Ulasan</a>
<?php } ?>