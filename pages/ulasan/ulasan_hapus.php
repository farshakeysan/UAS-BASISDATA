<?php
$id = $_GET['id'];
$query = mysqli_query($koneksi, "DELETE FROM ulasan WHERE id_ulasan=$id");

if ($query) {
  echo "<script>
        Swal.fire({
            title: 'Berhasil!',
            text: 'Data berhasil dihapus.',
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
            text: 'Data gagal dihapus. Silakan coba lagi.',
            icon: 'error',
            confirmButtonText: 'OK'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = '../pages/index.php?page=ulasan';
            }
        });
    </script>";
}
