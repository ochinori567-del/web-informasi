document.addEventListener('DOMContentLoaded', () => {
    
    const navLinks = document.querySelectorAll('nav a');
    const sections = document.querySelectorAll('.content-section');
    
    // Elemen Modal
    const profilModal = document.getElementById('profilModal');
    const closeBtn = document.querySelector('#profilModal .close-btn');

    // Fungsi Navigasi SPA
    function navigateToSection(targetId) {
        
        // 1. Logika untuk Menu Profil (Pop-up)
        if (targetId === '#profil') {
            profilModal.style.display = 'block';
            return; // Hentikan proses navigasi section di bawah
        }
        
        // 2. Logika Navigasi Antar Section
        sections.forEach(section => {
            section.style.display = 'none';
        });

        const targetSection = document.querySelector(targetId);
        if (targetSection) {
            targetSection.style.display = 'block';
            targetSection.scrollIntoView({ behavior: 'smooth' });
        }

        // 3. Update Status "Active" di Navigasi
        navLinks.forEach(link => {
            link.classList.remove('active');
            // Hanya tandai link yang menuju section, bukan link modal
            if (link.getAttribute('href') === targetId && targetId !== '#profil') {
                link.classList.add('active');
            }
        });
    }

    // Event Listener untuk Navigasi Menu
    navLinks.forEach(link => {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            const targetId = this.getAttribute('href');
            navigateToSection(targetId);
        });
    });

    // ----------------------------------------------------
    // Logika Menutup Modal
    
    // Saat tombol tutup (x) diklik
    closeBtn.onclick = function() {
        profilModal.style.display = "none";
    }

    // Saat pengguna mengklik di luar area modal
    window.onclick = function(event) {
        if (event.target == profilModal) {
            profilModal.style.display = "none";
        }
    }
    // ----------------------------------------------------

    // Tampilkan Dashboard secara default saat halaman dimuat
    navigateToSection('#dashboard');
});