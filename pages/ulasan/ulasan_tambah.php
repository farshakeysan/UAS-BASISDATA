<div class="container-fluid py-2">
  <div class="row">
    <div class="col-12">
      <div class="card my-4">
        <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
          <div class="bg-gradient-dark shadow-dark border-radius-lg pt-4 pb-3">
            <h6 class="text-white text-capitalize ps-3">Tambah Peminjaman</h6>
          </div>
        </div>
        <div class="card-body px-0 pb-2">
          <div class="table-responsive p-0">
            <div class="card-body">
              <div class="row">
                <div class="col-md-12">
                  <form method="post">
                    <?php
                    if (isset($_POST['submit'])) {
                      $id_buku = $_POST['id_buku'];
                      $id_user = $_SESSION['user']['id_user'];
                      $ulasan = $_POST['ulasan'];
                      $rating = $_POST['rating'];
                      $query = mysqli_query($koneksi, "INSERT INTO ulasan(id_buku, id_user, ulasan, rating) values('$id_buku', '$id_user', '$ulasan', '$rating')");

                      if ($query) {
                        echo "<script>
        Swal.fire({
            title: 'Berhasil!',
            text: 'Data berhasil disimpan.',
            icon: 'success',
            confirmButtonText: 'OK'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = '../pages/index.php?page=ulasan';
            }
        });
    </script>";
                      } else {
                        echo "<script>
        Swal.fire({
            title: 'Gagal!',
            text: 'Data gagal dimasukkan. Silakan coba lagi.',
            icon: 'error',
            confirmButtonText: 'OK'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = '../pages/index.php?page=ulasan';
            }
        });
    </script>";
                      }
                    }
                    ?>
                    <div class="row mb-3">
                      <div class="col-md-2">Nama Buku</div>
                      <div class="col-md-8">
                        <select class="form-control border rounded shadow-sm bg-white p-2" name="id_buku">
                          <?php
                          $test = mysqli_query($koneksi, "Select* from buku");
                          while ($buku = mysqli_fetch_array($test)) {
                          ?>
                            <option value="<?php echo htmlspecialchars($buku['id_buku'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($buku['judul'] ?? '', ENT_QUOTES, 'UTF-8'); ?></option>
                          <?php } ?>
                        </select>
                      </div>
                    </div>
                    <div class="row mb-3">
                      <div class="col-md-2">Ulasan</div>
                      <div class="col-md-8"><textarea type="text" class="form-control border rounded shadow-sm bg-white py-4" name="ulasan"></textarea></div>
                    </div>
                    <div class="row mb-3">
                      <div class="col-md-2">Rating</div>
                      <div class="col-md-8">
                        <select name="rating" class="form-control border rounded shadow-sm bg-white p-2">
                          <option>1</option>
                          <option>2</option>
                          <option>3</option>
                          <option>4</option>
                          <option>5</option>
                          <option>6</option>
                          <option>7</option>
                          <option>8</option>
                          <option>9</option>
                          <option>10</option>
                        </select>
                      </div>
                    </div>
                    <div class="row">
                      <div class="col-md-2"></div>
                      <div class="col-md-8">
                        <button type="submit" class="btn btn-dark" name="submit" value="submit">Simpan</button>
                        <a href="../pages/index.php?page=peminjaman" class="btn btn-outline-dark">Kembali</a>
                      </div>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>