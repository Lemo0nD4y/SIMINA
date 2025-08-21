// Fungsi Logout
    function logout() {
    window.location.href = "logout.php";
    }

document.addEventListener('DOMContentLoaded', function () {
    
    // Logout Button
    const logoutIcon = document.querySelector('.logout-icon');
    if (logoutIcon) {
        logoutIcon.addEventListener('click', function (event) {
            event.preventDefault(); // Mencegah redirect langsung dari <a>
            logout();
        });
    }

    // Popup Tambah Data
    const addItemBtn = document.getElementById('add-item-btn');
    const addItemPopup = document.getElementById('add-item-popup');
    const closePopupBtn = document.getElementById('close-popup-btn');

    if (addItemBtn && addItemPopup && closePopupBtn) {
        addItemBtn.addEventListener('click', function () {
            addItemPopup.style.display = 'block';
        });

        closePopupBtn.addEventListener('click', function () {
            addItemPopup.style.display = 'none';
        });

        document.addEventListener('click', function (event) {
            if (!addItemBtn.contains(event.target) && !addItemPopup.contains(event.target)) {
                addItemPopup.style.display = 'none';
            }
        });
    }

    // Popup Profil
    const profileIcon = document.querySelector('.profile-icon');
    const profilePopup = document.getElementById('profile-popup');
    const navLinks = document.querySelectorAll('.menu-container a');

    if (profileIcon && profilePopup) {
        // Tampilkan pop-up saat mouse masuk
        profileIcon.addEventListener('mouseenter', function () {
            profilePopup.style.display = 'block';
        });

        // Sembunyikan pop-up saat mouse keluar dari ikon atau popup
        profileIcon.addEventListener('mouseleave', function () {
            profilePopup.style.display = 'none';
        });

        profilePopup.addEventListener('mouseleave', function () {
            profilePopup.style.display = 'none';
        });

        // Sembunyikan pop-up jika klik di luar
        document.addEventListener('click', function (event) {
            if (!profileIcon.contains(event.target) && !profilePopup.contains(event.target)) {
                profilePopup.style.display = 'none';
            }
        });

        // Sembunyikan pop-up saat klik link navigasi
        navLinks.forEach(function (link) {
            link.addEventListener('click', function () {
                profilePopup.style.display = 'none';
            });
        });
    }

    // Modal Hapus
    const deleteBtn = document.getElementById('deleteBtn');
    const deleteModal = document.getElementById('deleteModal');
    const confirmDelete = document.getElementById('confirmDelete');
    const cancelDelete = document.getElementById('cancelDelete');
    const editForm = document.getElementById('editForm');

    if (deleteBtn && deleteModal && confirmDelete && cancelDelete && editForm) {
        deleteBtn.addEventListener('click', function () {
            deleteModal.style.display = 'block';
        });

        confirmDelete.addEventListener('click', function () {
            let input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'delete';
            input.value = '1';
            editForm.appendChild(input);
            editForm.submit();
        });

        cancelDelete.addEventListener('click', function () {
            deleteModal.style.display = 'none';
        });

        window.addEventListener('click', function (event) {
            if (event.target === deleteModal) {
                deleteModal.style.display = 'none';
            }
        });
    }
});