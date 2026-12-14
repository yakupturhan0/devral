// Devral - küçük arayüz yardımcıları (kütüphane gerektirmez)
document.addEventListener('DOMContentLoaded', () => {

    // 1) Silme gibi geri alınamaz işlemlerde onay sor
    document.querySelectorAll('[data-onay]').forEach(btn => {
        btn.addEventListener('click', e => {
            if (!confirm(btn.dataset.onay)) e.preventDefault();
        });
    });

    // 2) İlan detayında galeri
    const ana = document.querySelector('[data-galeri-ana]');
    document.querySelectorAll('.galeri-kucuk button').forEach(btn => {
        btn.addEventListener('click', () => {
            ana.src = btn.dataset.src;
            document.querySelectorAll('.galeri-kucuk button').forEach(b => b.classList.remove('aktif'));
            btn.classList.add('aktif');
        });
    });

    // 3) Fotoğraf seçince önizleme + sınır kontrolü
    document.querySelectorAll('[data-onizleme]').forEach(input => {
        const alan = input.closest('.yukleme-alani');
        const kutu = alan.nextElementSibling;
        const max = parseInt(input.dataset.max, 10);

        ['dragenter', 'dragover'].forEach(t => input.addEventListener(t, () => alan.classList.add('surukle')));
        ['dragleave', 'drop'].forEach(t => input.addEventListener(t, () => alan.classList.remove('surukle')));

        input.addEventListener('change', () => {
            kutu.innerHTML = '';
            const dosyalar = [...input.files];
            if (dosyalar.length > max) {
                alert(`En fazla ${max} fotoğraf seçebilirsin. İlk ${max} tanesi yüklenecek.`);
            }
            dosyalar.slice(0, max).forEach(f => {
                if (!f.type.startsWith('image/')) return;
                const img = document.createElement('img');
                img.src = URL.createObjectURL(f);
                img.alt = f.name;
                kutu.appendChild(img);
            });
        });
    });

    // 4) Karakter sayacı
    document.querySelectorAll('[data-sayac]').forEach(el => {
        const sayac = document.createElement('span');
        sayac.className = 'sayac';
        el.after(sayac);
        const guncelle = () => sayac.textContent = `${el.value.length} / ${el.maxLength}`;
        el.addEventListener('input', guncelle);
        guncelle();
    });

    // 5) Hazır mesaj butonları
    document.querySelectorAll('[data-hazir]').forEach(btn => {
        btn.addEventListener('click', () => {
            const ta = btn.closest('form').querySelector('textarea');
            ta.value = btn.dataset.hazir;
            ta.focus();
        });
    });

    // 6) Sohbet: en alta kaydır, Enter ile gönder
    const akis = document.querySelector('[data-mesaj-akisi]');
    if (akis) akis.scrollTop = akis.scrollHeight;
    document.querySelectorAll('[data-enter-gonder]').forEach(ta => {
        ta.addEventListener('keydown', e => {
            if (e.key === 'Enter' && !e.shiftKey && ta.value.trim() !== '') {
                e.preventDefault();
                ta.form.requestSubmit();
            }
        });
    });

    // 7) Çift gönderimi engelle
    document.querySelectorAll('form').forEach(f => {
        f.addEventListener('submit', () => {
            setTimeout(() => f.querySelectorAll('button:not([name])').forEach(b => b.disabled = true), 0);
        });
    });

    // 8) Flash mesajları birkaç saniye sonra soldur
    setTimeout(() => document.querySelectorAll('.flash-basari, .flash-bilgi').forEach(f => {
        f.style.transition = 'opacity .5s';
        f.style.opacity = '0';
        setTimeout(() => f.remove(), 500);
    }), 4000);
});
