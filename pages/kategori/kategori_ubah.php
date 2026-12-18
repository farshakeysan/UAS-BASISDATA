<div class="container-fluid py-2">
  <div class="row">
    <div class="col-12">
      <div class="card my-4">
        <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
          <div class="bg-gradient-dark shadow-dark border-radius-lg pt-4 pb-3">
            <h6 class="text-white text-capitalize ps-3">Ubah Kategori</h6>
          </div>
        </div>
        <div class="card-body px-0 pb-2">
          <div class="table-responsive p-0">
            <div class="card-body">
              <div class="row">
                <div class="col-md-12">
                  <form method="post">
                    <?php
                    $id = $_GET['id'];
                    if (isset($_POST['submit'])) {
                      $kategori = $_POST['kategori'];
                      $query = mysqli_query($koneksi, "UPDATE kategori set kategori='$kategori' WHERE id_kategori=$id");

                      if ($query) {
                        echo "<script>
        Swal.fire({
            title: 'Berhasil!',
            text: 'Data berhasil diubah.',
            icon: 'success',
            confirmButtonText: 'OK'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = '../pages/index.php?page=kategori';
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
                window.location.href = '../pages/index.php?page=kategori';
            }
        });
    </script>";
                      }
                    }
                    $query = mysqli_query($koneksi, "SELECT*FROM kategori where id_kategori=$id");
                    $data = mysqli_fetch_array($query);
                    ?>
                    <div class="row mb-3">
                      <div class="col-md-2">Nama Kategori</div>
                      <div class="col-md-8"><input type="text" class="form-control border rounded shadow-sm bg-white p-2" name="kategori"></div>
                    </div>
                    <div class="row">
                      <div class="col-md-2"></div>
                      <div class="col-md-8">
                        <button type="submit" class="btn btn-dark" name="submit" value="submit">Simpan</button>
                        <a href="../pages/index.php?page=kategori" class="btn btn-outline-dark">Kembali</a>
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