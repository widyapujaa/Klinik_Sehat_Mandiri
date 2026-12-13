function showAlert(icon, title, message, redirectUrl) {
  Swal.fire({
    icon: icon,
    title: title,
    text: message,
    allowOutsideClick: false,
    allowEscapeKey: false
  }).then((result) => {
    if (result.isConfirmed) {
      window.location.href = redirectUrl;
    }
  });
}

function showConfirm(icon, title, message, redirectUrl) {
  Swal.fire({
    icon: icon,
    title: title,
    text: message,
    showCancelButton: true,
    confirmButtonColor: "#3085d6",
    cancelButtonColor: "#d33",
    cancelButtonText: "Batal",
    confirmButtonText: "Yakin",
  }).then((result) => {
    if (result.isConfirmed) {
      window.location.href = redirectUrl;
    }
  });
}

// Pencarian otomatis: form dikirim 500 ms setelah pengguna berhenti mengetik
// Pakai atribut data-autosubmit pada input pencarian
document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll("[data-autosubmit]").forEach(function (input) {
    input.addEventListener("keyup", function () {
      clearTimeout(this.delay);
      this.delay = setTimeout(() => {
        this.form.submit();
      }, 500);
    });
  });
});
