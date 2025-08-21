    function logout() {
    window.location.href = "../logout.php";
    }


document.addEventListener('DOMContentLoaded', function () {
    
    const addItemBtn = document.getElementById('add-item-btn');
    const popup = document.getElementById('add-item-popup');
    const closePopupBtn = document.getElementById('close-popup-btn');


    if (addItemBtn && popup && closePopupBtn) {
    // Ketika ikon tambah data diklik
    addItemBtn.addEventListener('click', function () {
        popup.style.display = 'block';
    });

    // Ketika tombol tutup diklik
    closePopupBtn.addEventListener('click', function () {
        popup.style.display = 'none';
    });

    // Sembunyikan pop-up jika pengguna mengklik di luar area pop-up
    document.addEventListener('click', function (event) {
        if (!addItemBtn.contains(event.target) && !popup.contains(event.target)) {
            popup.style.display = 'none';
            }
        });
    }    
});

document.addEventListener('DOMContentLoaded', function () {
    const profileIcon = document.querySelector('.profile-icon');
    const profilePopup = document.getElementById('profile-popup');
    const navLinks = document.querySelectorAll('.menu-container a'); // Ambil semua link navigasi

    // Tampilkan pop-up ketika mouse masuk ke ikon profil
    profileIcon.addEventListener('mouseenter', function () {
        profilePopup.style.display = 'block';
    });

    // Sembunyikan pop-up ketika mouse meninggalkan ikon profil atau pop-up
    profileIcon.addEventListener('mouseleave', function () {
        profilePopup.style.display = 'none';
    });

    profilePopup.addEventListener('mouseleave', function () {
        profilePopup.style.display = 'none';
    });

    // Sembunyikan pop-up jika pengguna mengklik di luar area pop-up
    document.addEventListener('click', function (event) {
        if (!profileIcon.contains(event.target) && !profilePopup.contains(event.target)) {
            profilePopup.style.display = 'none';
        }
    });

    // Sembunyikan pop-up ketika pengguna mengklik link navigasi
    navLinks.forEach(function (link) {
        link.addEventListener('click', function () {
            profilePopup.style.display = 'none';
        });
    });
});