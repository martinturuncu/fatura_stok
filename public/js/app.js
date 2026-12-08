// ---- Ay/yıl seçici: değişince ilgili aya git ----
(function () {
    var aySec = document.getElementById('ay-sec');
    var yilSec = document.getElementById('yil-sec');
    if (!aySec || !yilSec) return;

    function git() {
        window.location.href = '/ay/' + yilSec.value + '/' + aySec.value;
    }
    aySec.addEventListener('change', git);
    yilSec.addEventListener('change', git);
})();

// ---- Silme onayı ----
document.querySelectorAll('.sil-form').forEach(function (form) {
    form.addEventListener('submit', function (e) {
        if (!confirm('Bu kaydı silmek istediğinize emin misiniz?')) {
            e.preventDefault();
        }
    });
});

function sayiOku(el) { return el && el.value !== '' ? parseFloat(el.value) : 0; }

// ---- Fatura formu: kalem tablosu (çoklu ayar) + canlı hesap ----
(function () {
    var tablo = document.getElementById('kalem-tablo');
    if (!tablo) return;

    var govde = tablo.querySelector('tbody');
    var iscilik = document.getElementById('iscilik');
    var kdv = document.getElementById('kdv');
    var total = document.getElementById('total');
    var totalElleDegisti = total && total.value !== '';

    function satirHas(satir) {
        var gram = sayiOku(satir.querySelector('.kalem-gram'));
        var milyem = sayiOku(satir.querySelector('.kalem-milyem'));
        var has = gram * milyem;
        satir.querySelector('.kalem-has').textContent = has
            ? has.toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 4 })
            : '';
    }

    function totalHesapla() {
        if (!total || totalElleDegisti) return;
        var altinToplam = 0;
        govde.querySelectorAll('.kalem-altin').forEach(function (el) { altinToplam += sayiOku(el); });
        var t = altinToplam + sayiOku(iscilik) + sayiOku(kdv);
        if (t > 0) total.value = t.toFixed(2);
    }

    govde.addEventListener('change', function (e) {
        if (e.target.classList.contains('kalem-ayar')) {
            var satir = e.target.closest('tr');
            var m = (window.MILYEM || {})[e.target.value];
            if (m !== undefined) {
                satir.querySelector('.kalem-milyem').value = m;
            }
            satirHas(satir);
        }
    });

    govde.addEventListener('input', function (e) {
        if (e.target.classList.contains('kalem-gram') || e.target.classList.contains('kalem-milyem')) {
            satirHas(e.target.closest('tr'));
        }
        if (e.target.classList.contains('kalem-altin')) {
            totalHesapla();
        }
    });

    govde.addEventListener('click', function (e) {
        if (e.target.classList.contains('kalem-sil')) {
            if (govde.querySelectorAll('.kalem-satir').length > 1) {
                e.target.closest('tr').remove();
                totalHesapla();
            } else {
                alert('En az bir kalem olmalı.');
            }
        }
    });

    var ekleButon = document.getElementById('kalem-ekle');
    if (ekleButon) {
        ekleButon.addEventListener('click', function () {
            var satirlar = govde.querySelectorAll('.kalem-satir');
            var yeni = satirlar[satirlar.length - 1].cloneNode(true);
            var indeks = satirlar.length;
            // isimlerdeki indeksi güncelle, değerleri sıfırla
            yeni.querySelectorAll('select, input').forEach(function (el) {
                el.name = el.name.replace(/kalemler\[\d+\]/, 'kalemler[' + indeks + ']');
                if (el.tagName === 'INPUT') el.value = '';
                if (el.tagName === 'SELECT') el.value = '';
            });
            yeni.querySelector('.kalem-has').textContent = '';
            govde.appendChild(yeni);
        });
    }

    [iscilik, kdv].forEach(function (el) {
        if (el) el.addEventListener('input', totalHesapla);
    });
    if (total) {
        total.addEventListener('input', function () { totalElleDegisti = true; });
    }

    govde.querySelectorAll('.kalem-satir').forEach(satirHas);
})();

// ---- PDF önizleme: fazla okunan altın kalemini sil ----
document.querySelectorAll('.onizleme-kalemler').forEach(function (govde) {
    govde.addEventListener('click', function (e) {
        if (!e.target.classList.contains('kalem-sil')) return;
        if (govde.querySelectorAll('tr').length > 1) {
            e.target.closest('tr').remove();
        } else {
            alert('En az bir kalem olmalı.');
        }
    });
});

// ---- Pusula formu: tek ayar canlı hesap ----
(function () {
    var ayar = document.getElementById('ayar');
    var gram = document.getElementById('gram');
    var milyem = document.getElementById('milyem');
    var hasGoster = document.getElementById('has-goster');
    if (!gram || !milyem || !hasGoster) return;

    var altin = document.getElementById('altin');
    var iscilik = document.getElementById('iscilik');
    var kdv = document.getElementById('kdv');
    var total = document.getElementById('total');
    var totalElleDegisti = total && total.value !== '';

    function hasHesapla() {
        var h = sayiOku(gram) * sayiOku(milyem);
        hasGoster.value = h ? h.toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 4 }) : '';
    }

    function totalHesapla() {
        if (!total || totalElleDegisti) return;
        var t = sayiOku(altin) + sayiOku(iscilik) + sayiOku(kdv);
        if (t > 0) total.value = t.toFixed(2);
    }

    if (ayar) {
        ayar.addEventListener('change', function () {
            var m = (window.MILYEM || {})[ayar.value];
            if (m !== undefined) {
                milyem.value = m;
                hasHesapla();
            }
        });
    }

    [gram, milyem].forEach(function (el) { el.addEventListener('input', hasHesapla); });
    [altin, iscilik, kdv].forEach(function (el) {
        if (el) el.addEventListener('input', totalHesapla);
    });
    if (total) {
        total.addEventListener('input', function () { totalElleDegisti = true; });
    }

    hasHesapla();
})();

// ---- PDF yükleme: sürükle-bırak + çoklu dosya biriktirme ----
(function () {
    var alan = document.getElementById('birakma-alani');
    if (!alan) return;

    var girdi = document.getElementById('pdf-girdi');
    var liste = document.getElementById('dosya-listesi');
    var gonder = document.getElementById('yukle-gonder');
    var sayac = document.getElementById('dosya-sayac');
    var dosyalar = [];

    function boyut(b) {
        return b > 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.ceil(b / 1024) + ' KB';
    }

    function esitle() {
        var dt = new DataTransfer();
        dosyalar.forEach(function (f) { dt.items.add(f); });
        girdi.files = dt.files;

        liste.innerHTML = '';
        dosyalar.forEach(function (f, i) {
            var li = document.createElement('li');
            var ad = document.createElement('span');
            ad.textContent = '📄 ' + f.name + ' (' + boyut(f.size) + ')';
            var sil = document.createElement('button');
            sil.type = 'button';
            sil.className = 'dosya-sil';
            sil.textContent = '✕';
            sil.title = 'Listeden çıkar';
            sil.addEventListener('click', function () {
                dosyalar.splice(i, 1);
                esitle();
            });
            li.appendChild(ad);
            li.appendChild(sil);
            liste.appendChild(li);
        });

        gonder.disabled = dosyalar.length === 0;
        sayac.textContent = dosyalar.length ? dosyalar.length + ' dosya seçildi' : '';
    }

    function ekle(yeniDosyalar) {
        Array.prototype.forEach.call(yeniDosyalar, function (f) {
            if (!/\.(pdf|xlsx)$/i.test(f.name)) return;
            var zatenVar = dosyalar.some(function (d) { return d.name === f.name && d.size === f.size; });
            if (!zatenVar) dosyalar.push(f);
        });
        esitle();
    }

    alan.addEventListener('click', function (e) {
        if (e.target !== girdi) girdi.click();
    });

    // Sunucu tek istekte en fazla 20 dosya kabul ediyor (max_file_uploads). Dosyaları
    // 20'şerli parçalar halinde sırayla gönder, sonra toplu önizlemeye geç.
    var form = document.getElementById('yukle-form');
    var PARCA = 20;
    if (form && form.dataset.parcaUrl && window.fetch && window.FormData) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!dosyalar.length) return;

            var id = Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 10);
            var token = form.querySelector('input[name="_token"]').value;
            var yon = form.querySelector('select[name="yon"]').value;
            var toplam = dosyalar.length;
            var gonderilen = 0;

            gonder.disabled = true;
            sayac.textContent = 'Yükleniyor: 0 / ' + toplam;

            function sonraki() {
                if (gonderilen >= toplam) {
                    sayac.textContent = 'Tamamlandı, önizleme açılıyor...';
                    window.location.href = form.dataset.onizlemeUrl.replace('__ID__', id);
                    return;
                }

                var parca = dosyalar.slice(gonderilen, gonderilen + PARCA);
                var fd = new FormData();
                fd.append('_token', token);
                fd.append('yon', yon);
                fd.append('yukleme_id', id);
                parca.forEach(function (f) { fd.append('pdfler[]', f, f.name); });

                fetch(form.dataset.parcaUrl, {
                    method: 'POST',
                    body: fd,
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                }).then(function (r) {
                    return r.json().catch(function () { return {}; }).then(function (j) {
                        if (!r.ok) {
                            var mesaj = (j && j.message) ? j.message : ('Sunucu hatası (' + r.status + ')');
                            if (j && j.errors) {
                                mesaj = Object.keys(j.errors).map(function (k) { return j.errors[k].join(' '); }).join('\n');
                            }
                            throw new Error(mesaj);
                        }
                        return j;
                    });
                }).then(function () {
                    gonderilen += parca.length;
                    sayac.textContent = 'Yükleniyor: ' + gonderilen + ' / ' + toplam;
                    sonraki();
                }).catch(function (err) {
                    alert('Yükleme yarıda kaldı (' + gonderilen + ' / ' + toplam + ' dosya gönderildi):\n' + err.message);
                    gonder.disabled = false;
                    sayac.textContent = toplam + ' dosya seçildi';
                });
            }

            sonraki();
        });
    }

    girdi.addEventListener('change', function () {
        ekle(girdi.files);
    });

    ['dragenter', 'dragover'].forEach(function (ev) {
        alan.addEventListener(ev, function (e) {
            e.preventDefault();
            alan.classList.add('aktif');
        });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
        alan.addEventListener(ev, function (e) {
            e.preventDefault();
            alan.classList.remove('aktif');
        });
    });
    alan.addEventListener('drop', function (e) {
        ekle(e.dataTransfer.files);
    });

    // Alanın dışına bırakılırsa tarayıcının PDF'i açmasını engelle
    ['dragover', 'drop'].forEach(function (ev) {
        document.addEventListener(ev, function (e) { e.preventDefault(); });
    });
})();

// ---- Pusula: iade edilen fatura no -> tarih önerisi ----
(function () {
    var noAlan = document.getElementById('iade-fatura-no');
    var tarihAlan = document.getElementById('iade-fatura-tarihi');
    if (!noAlan || !tarihAlan) return;

    noAlan.addEventListener('blur', function () {
        var no = noAlan.value.trim();
        if (!no) return;
        fetch('/api/fatura-bilgi?no=' + encodeURIComponent(no))
            .then(function (r) { return r.json(); })
            .then(function (veri) {
                if (veri && veri.tarih && !tarihAlan.value) {
                    tarihAlan.value = veri.tarih;
                }
            })
            .catch(function () {});
    });
})();
