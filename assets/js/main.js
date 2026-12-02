
// ========================================
// INISIALISASI JAVASCRIPT
// ========================================

document.addEventListener("DOMContentLoaded", function () {


    // ========================================
    // 1. SHOW / HIDE PASSWORD
    // ========================================

    const passwordInput = document.getElementById("password");
    const togglePassword = document.getElementById("togglePassword");
    const eyeSlash = document.getElementById("eyeSlash");

    if (passwordInput && togglePassword && eyeSlash) {

        togglePassword.addEventListener("click", function () {

            const isHidden = passwordInput.type === "password";

            passwordInput.type = isHidden ? "text" : "password";

            eyeSlash.style.display = isHidden ? "block" : "none";

            togglePassword.setAttribute(
                "aria-label",
                isHidden
                    ? "Sembunyikan password"
                    : "Tampilkan password"
            );

            togglePassword.setAttribute(
                "aria-pressed",
                String(isHidden)
            );

        });

    }


    // ========================================
    // 2. MODAL HAPUS PROGRESS QIROATI
    // ========================================

    const modal = document.getElementById(
        "progressDeleteModal"
    );

    const cancelButton = document.getElementById(
        "cancelDeleteProgress"
    );

    const confirmButton = document.getElementById(
        "confirmDeleteProgress"
    );

    const deleteButtons = document.querySelectorAll(
        ".progress-open-delete"
    );


    // Modal hanya dijalankan jika tersedia

    if (!modal || !cancelButton || !confirmButton) {
        return;
    }


    let selectedForm = null;
    let selectedButton = null;


    // ========================================
    // 3. MEMBUKA MODAL
    // ========================================

    deleteButtons.forEach(function (button) {

        button.addEventListener("click", function () {

            const form = button.closest(
                ".progress-delete-form"
            );

            if (!form) {
                return;
            }


            // Fallback untuk browser lama

            if (typeof modal.showModal !== "function") {

                if (window.confirm(
                    "Hapus progress " +
                    form.dataset.namaSiswa +
                    " sesi " +
                    form.dataset.sesi +
                    "?"
                )) {

                    form.requestSubmit();

                }

                return;

            }


            selectedForm = form;
            selectedButton = button;


            // Mengisi detail modal

            document.getElementById(
                "deleteNamaSiswa"
            ).textContent = form.dataset.namaSiswa;

            document.getElementById(
                "deleteSesi"
            ).textContent = form.dataset.sesi;

            document.getElementById(
                "deleteTanggal"
            ).textContent = form.dataset.tanggal;

            document.getElementById(
                "deleteHalaman"
            ).textContent = form.dataset.halaman;

            document.getElementById(
                "deleteStatus"
            ).textContent = form.dataset.status;


            // Mengaktifkan tombol konfirmasi

            confirmButton.disabled = false;


            // Menampilkan modal

            if (!modal.open) {

                modal.showModal();

                cancelButton.focus();

            }

        });

    });


    // ========================================
    // 4. MEMBATALKAN PENGHAPUSAN
    // ========================================

    cancelButton.addEventListener("click", function () {

        modal.close();

    });


    // ========================================
    // 5. MENGONFIRMASI PENGHAPUSAN
    // ========================================

    confirmButton.addEventListener("click", function () {

        if (!selectedForm || confirmButton.disabled) {
            return;
        }

        // Mencegah klik berulang

        confirmButton.disabled = true;

        // Mengirim data melalui POST

        selectedForm.requestSubmit();

    });


    // ========================================
    // 6. MEMBERSIHKAN MODAL
    // ========================================

    modal.addEventListener("close", function () {

        if (selectedButton) {

            selectedButton.focus();

        }

        selectedForm = null;
        selectedButton = null;

        confirmButton.disabled = false;

    });

});
