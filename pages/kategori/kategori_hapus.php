<?php
$id = $_GET['id'];
$query = mysqli_query($koneksi, "DELETE FROM kategori WHERE id_kategori=$id");

if ($query) {
  echo "<script>
        Swal.fire({
            title: 'Berhasil!',
            text: 'Data berhasil dihapus.',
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
            text: 'Data gagal dihapus. Silakan coba lagi.',
            icon: 'error',
            confirmButtonText: 'OK'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = '../pages/index.php?page=kategori';
            }
        });
    </script>";
}
?>
