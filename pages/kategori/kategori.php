 <style>
   .btn {
     padding: 10px 15px;
     font-size: 14px;
   }

   @media (max-width: 768px) {
     .btn {
       padding: 12px 20px;
       font-size: 16px;
     }
   }
 </style>
 <div class="container-fluid py-2">
   <div class="row">
     <div class="col-12">
       <div class="card my-4">
         <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
           <div class="bg-gradient-dark shadow-dark border-radius-lg pt-4 pb-3">
             <h6 class="text-white text-capitalize ps-3">Daftar Kategori</h6>
           </div>
         </div>
         <div class="card-body px-0 pb-2">
           <div class="table-responsive p-0">
             <table class="table align-items-center mb-0">
               <thead>
                 <tr>
                   <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">No</th>
                   <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Nama Kategori</th>
                   <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Aksi</th>
                 </tr>
               </thead>
               <tbody>
                 <?php
                  $i = 1;
                  $query = mysqli_query($koneksi, "Select * from kategori");
                  while ($data = mysqli_fetch_array($query)) {
                  ?>
                   <tr>
                     <td>
                       <div class="d-flex px-2 py-1">
                         <div class="d-flex flex-column justify-content-center">
                           <h6 class="mb-0 text-sm"><?php echo $i++; ?></h6>
                         </div>
                       </div>
                     </td>
                     <td>
                       <p class="text-xs font-weight-bold mb-0"> <?php echo htmlspecialchars($data['kategori'] ?? '', ENT_QUOTES, 'UTF-8'); ?> </p>
                     </td>
                     <td class="text-weight">
                       <a class="btn btn-outline-dark text-xs font-weight-bold py-2" href="../pages/index.php?page=kategori_ubah&&id=<?php echo htmlspecialchars($data['id_kategori'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">Ubah</a>
                       <a
                         href="javascript:void(0);"
                         class="btn btn-outline-danger text-xs font-weight-bold py-2 delete-category"
                         data-url="../pages/index.php?page=kategori_hapus&&id=<?php echo htmlspecialchars($data['id_kategori'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                         data-kategori="<?php echo htmlspecialchars($data['kategori'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                         Hapus
                       </a>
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
   <script>
     document.addEventListener("DOMContentLoaded", function() {
       // Tangkap semua tombol dengan kelas `delete-category`
       const deleteButtons = document.querySelectorAll(".delete-category");

       deleteButtons.forEach((button) => {
         button.addEventListener("click", function() {
           // Ambil data dari atribut tombol
           const kategori = this.getAttribute("data-kategori");
           const url = this.getAttribute("data-url");

           // SweetAlert dialog responsif
           const swalWithBootstrapButtons = Swal.mixin({
             customClass: {
               confirmButton: "btn btn-success",
               cancelButton: "btn btn-danger"
             },
             buttonsStyling: false,
             width: window.innerWidth < 768 ? '90%' : '40%', // Lebar responsif
             padding: '2rem', // Sesuaikan padding untuk ruang lebih nyaman
           });

           swalWithBootstrapButtons.fire({
             title: `Apakah Anda yakin?`,
             text: `Data kategori ini (${kategori}) akan dihapus!`,
             icon: "warning",
             showCancelButton: true,
             confirmButtonText: "Ya, hapus!",
             cancelButtonText: "Batal",
             reverseButtons: true
           }).then((result) => {
             if (result.isConfirmed) {
               // Redirect ke URL penghapusan
               window.location.href = url;
             } else if (result.dismiss === Swal.DismissReason.cancel) {
               swalWithBootstrapButtons.fire({
                 title: "Dibatalkan",
                 text: "Data kategori aman ❤",
                 icon: "error"
               });
             }
           });
         });
       });
     });
   </script>
   <a href="../pages/index.php?page=kategori_tambah" class="ms-auto btn btn-dark">+ Tambah Kategori</a>