# Fatura Takip — Kuyumcu Satış / Gider Takip Programı

Excel'deki "FATURA SATIŞ LİSTESİ" dosyasının yerini alan web uygulaması.
e-Arşiv / e-Fatura PDF'leri yüklenince veriler otomatik okunur; gider pusulası
ve faturalar elle de girilebilir. Her şey ay ay organize edilir, ay sonunda
Excel'deki gibi toplam blokları bulunur. Veritabanı: SQLite.

## Başlatma

```bash
php artisan serve
```

Sonra tarayıcıda `http://localhost:8000` açın. Program otomatik olarak içinde
bulunulan ayın sayfasını açar.

## Özellikler

- **PDF Yükle**: Birden çok e-Arşiv/e-Fatura PDF'i aynı anda yüklenir; fatura
  no, tarih, tip, ayar, gram, altın tutarı, işçilik, KDV, toplam ve satış yeri
  otomatik okunur. Kaydetmeden önce önizlemede kontrol edilip düzeltilebilir.
  Mükerrer fatura no'lar uyarılır. PDF dosyası saklanır; listeden 📄 ile açılır.
- **Aylık görünüm**: Kesilen faturalar + TOTAL + ayar bazında has dökümü +
  TOPLAM HAS, gider pusulası + TOPLAM, düşülecek stok (satış − iade = kalan),
  gelen fatura + TOPLAM.
- **Gider pusulası**: Elle girilir. İade edilen fatura no yazılınca tarihi
  otomatik önerilir. Ayar seçilince milyem, gram × milyem = has ve
  altın + işçilik + KDV = TOTAL otomatik hesaplanır.
- **Gelen fatura**: PDF ile veya elle girilir (firma alanıyla).
- **Yıllık özet**: 12 ayın satış / iade / kalan / gelen toplamları.
- **Stok**: Başlangıç stoğu ayar bazında girilir; mevcut stok otomatik izlenir
  (başlangıç + gelen fatura + iade − satış), gram ve has olarak.
- **İptal**: Kayıtlar silinmeden "iptal" işaretlenebilir; toplamlara katılmaz.

## Ayarlar

`config/kuyum.php` içinde:

- Ayar → milyem tablosu (8: 0,333 — 14: 0,585 — 18: 0,750 — 22: 0,916 — 24: 0,995)
- Satış yeri seçenekleri (ATÖLYE, ETSY, HAVALE, DİANORA, TRENDYOL, KAPIDA ÖDEME)
- Gider pusulası cinsi seçenekleri

## Testler

```bash
php artisan test
```
