<style>

</style>
<div id="loader-page">
	<div class="loader-name">Loading</div>
	<div class="loader-circle"></div>
</div>
<script>
// Ganti nilai ini untuk menyesuaikan waktu
const waktuLoader = 5000;

// Atur waktu loader sesuai nilai di atas
window.addEventListener("load", () => {
    setTimeout(() => {
        document.getElementById("loader").style.display = "none";
    }, waktuLoader);
});

</script>

