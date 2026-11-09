# Makale İstatistik Gösterimi Eklentisi - OJS 3.3

[English](README.md)

Open Journal Systems web sitenizde makale görüntülenme sayılarını ve galley indirme istatistiklerini görüntüleyin.

## Açıklama

Bu eklenti, makale istatistiklerini (özet görüntülenme ve PDF/galley indirme sayıları) temiz ve modern bir tasarımla gösterir. İstatistikler makale detay sayfalarında, sayı içindekiler listesinde ve anasayfada görüntülenebilir.

### Özellikler

- **Çoklu Gösterim Konumları**: İstatistikleri makale sayfalarında, sayı içindekilerde ve anasayfada gösterin
- **İki Görsel Stil**: Rozet stili (renkli kartlar) veya Satır içi stil (temiz metin)
- **İki Görünüm**: Renkli ya da Tema uyumlu (saydam zemin, ince çerçeve, temanın metin rengi)
- **Üç Pozisyon Seçeneği**: Başlık altı, özet altı veya makale yan çubuğu
- **Çoklu Tema Desteği**: Default, Manuscript, Classic, Pragma, Health Sciences, Immersion, Bootstrap3 ve diğer OJS temalarıyla çalışır
- **Duyarlı Tasarım**: Hem masaüstü hem de mobil cihazlar için optimize edilmiş
- **İki Dil Desteği**: İngilizce ve Türkçe dil desteği

## Gereksinimler

- OJS 3.3.x
- Kullanım İstatistikleri Eklentisi etkinleştirilmiş olmalı

## Kurulum

1. En son sürümü indirin (`articleStatisticsDisplay-ojs3.3-<sürüm>.tar.gz`)
2. **Ayarlar → Web Sitesi → Eklentiler → Yeni Eklenti Yükle** bölümüne gidin
3. İndirdiğiniz dosyayı yükleyin
4. **Genel Eklentiler** altında eklentiyi etkinleştirin
5. Görüntüleme seçeneklerini yapılandırmak için **Ayarlar**'a tıklayın

## Yapılandırma

### Genel Ayarlar

- **Gösterim Konumları**: İstatistiklerin nerede gösterileceğini seçin
  - Makale detay sayfası
  - Sayı içindekiler listesi
  - Anasayfa (güncel sayı)

- **İstatistik Türleri**: Hangi istatistiklerin gösterileceğini seçin
  - Özet/makale görüntülenme sayısı
  - Galley (PDF, HTML vb.) indirme sayısı

- **Rozet Görünümü**:
  - Renkli (varsayılan): mavi ve yeşil rozetler
  - Tema uyumlu (sade): saydam zemin, ince çerçeve ve temanın metin rengi; açık ve koyu temalara uyar

### Makale Detay Sayfası Ayarları

- **Gösterim Stili**:
  - Rozet Stili: Gradyan arka planlı renkli rozetler
  - Satır İçi Stil: Sol kenarlık vurgulu temiz metin

- **Pozisyon**:
  - Makale başlığının altında
  - Özet metninin altında
  - Makale yan çubuğu (dikey düzen)

## Ekran Görüntüleri

### Rozet Stili
```
┌─────────────────────────────────────────────┐
│ [👁 Özet Görüntüleme: 338] [⬇ PDF İndirme: 173] │
└─────────────────────────────────────────────┘
```

### Satır İçi Stil
```
┃ 👁 Özet Görüntüleme: 338 | ⬇ PDF İndirme: 173
```

### Liste Görünümü (Sayı İçindekiler / Anasayfa)
```
[PDF] [👁 366] [⬇ 177]
```

## Uyumluluk

Aşağıdaki OJS 3.3 temalarıyla test edilmiştir:
- Default Tema
- Manuscript Tema
- Classic Tema
- Pragma Tema
- Health Sciences Tema
- Immersion Tema (1.2.5.0'dan beri)
- Bootstrap3 Tema

Sürüm geçmişi için [CHANGELOG.md](CHANGELOG.md) dosyasına bakın.

## Lisans

Bu eklenti GNU Genel Kamu Lisansı v3.0 ile lisanslanmıştır.

## Yazar

**Kerim Sarıgül**

## Destek

Hata raporları ve özellik istekleri için lütfen GitHub Issues sayfasını kullanın.
