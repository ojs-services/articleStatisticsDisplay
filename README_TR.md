# Makale İstatistik Gösterimi Eklentisi - OJS 3.4 ve 3.5

[English](README.md)

Open Journal Systems web sitenizde makale görüntülenme sayılarını ve galley indirme istatistiklerini görüntüleyin.

## Açıklama

Bu eklenti, makale istatistiklerini (özet görüntülenme ve PDF/galley indirme sayıları) temiz ve modern bir tasarımla gösterir. İstatistikler makale detay sayfalarında, sayı içindekiler listesinde ve anasayfada görüntülenebilir.

### Özellikler

- **Çoklu Gösterim Konumları**: İstatistikleri makale sayfalarında, sayı içindekilerde ve anasayfada gösterin
- **İki Görsel Stil**: Rozet stili (renkli kartlar) veya Satır içi stil (temiz metin)
- **İki Görünüm**: Renkli ya da Tema uyumlu (saydam zemin, ince çerçeve, temanın metin rengi)
- **Üç Pozisyon Seçeneği**: Başlık altı, özet altı veya makale yan çubuğu
- **Birçok temayla çalışır**: önce bilinen tema yapıları, sonra genel kurallar (makale başlığı, "Özet" başlığı, yan sütun, galley düğmeleri). Tema bunların hiçbirini sunmuyorsa istatistikler temanın kendi eklenti alanında kalır.
- **Veritabanını yormaz**: sayı içindekiler ve anasayfa bütün sayıları iki sorguyla okur
- **Okunur sayılar**: arayüz dilinin binlik ayracı (2,373 / 2.373)
- **Erişilebilir**: ekran okuyucular için etiketli; "hareketi azalt" ve yüksek karşıtlık modlarına uyar
- **Duyarlı Tasarım**: Hem masaüstü hem de mobil cihazlar için optimize edilmiş
- **Diller**: İngilizce ve Türkçe; öbür arayüz dillerinde eklentinin metinleri İngilizce görünür

## Gereksinimler

- OJS 3.4.x ya da 3.5.x
- OJS'nin topladığı kullanım istatistikleri (Ayarlar → Web Sitesi → İstatistikler)

OJS 3.3 için bu eklentinin 1.2.x sürümlerini kullanın.

## Kurulum

1. En son sürümü indirin (`articleStatisticsDisplay-ojs3.4-3.5-<sürüm>.tar.gz`)
2. **Ayarlar → Web Sitesi → Eklentiler → Yeni Eklenti Yükle** bölümüne gidin
3. İndirdiğiniz dosyayı yükleyin
4. **Genel Eklentiler** altında eklentiyi etkinleştirin
5. Görüntüleme seçeneklerini yapılandırmak için **Ayarlar**'a tıklayın

Kurulu bir kopyayı güncellemek için yeni eklenti olarak yüklemeyin; eklentinin satırındaki **Yükselt** düğmesini kullanın.

Yanlış OJS sürümünün paketi yüklenirse eklenti listesinde "Makale İstatistik Gösterimi: yanlış paket" yazar ve eklenti etkinleştirilemez. Orada silin ve OJS 3.3 paketini **Yeni Eklenti Yükle** ile yükleyin. Bu paket OJS 3.3'te **Yükselt** ile seçilmiş olsa da bu yol çalışır: eklenti kendi sürüm kaydını OJS 3.3 sürümüne geri alır, OJS de OJS 3.3 paketini sürüm düşürme sayıp reddetmez. Ayarlar korunur.

OJS 3.3 sürümü kurulu olan dergiler: OJS yükseltmesinden sonra eski eklenti klasörü kalmadığı için eklentinin listede satırı olmaz; bu paketi **Yeni Eklenti Yükle** ile kurun. Ayarlar korunur.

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
  - Özet metninin altında (yeni kurulumlarda varsayılan; makalenin özeti yoksa özetin duracağı yerde ya da temanın eklenti alanında)
  - Makale yan çubuğu (dikey düzen)

## Sürümler ve dallar

| OJS | Eklenti sürümleri | Git dalı | Paket adı |
|---|---|---|---|
| 3.3 | 1.2.x | `ojs-3.3` | `articleStatisticsDisplay-ojs3.3-<sürüm>.tar.gz` |
| 3.4 ve 3.5 | 2.3.0.0 ve sonrası | `ojs-3.4-3.5` | `articleStatisticsDisplay-ojs3.4-3.5-<sürüm>.tar.gz` |

`main` dalı, eski bağlantılar çalışmaya devam etsin diye ilk açık sürümü (1.2.4) tutar.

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

OJS 3.4.0.10 ve 3.5.0.3 üzerinde aşağıdaki temalarla sınanmıştır (üç pozisyonun her biri ve sayı içindekiler):
- Default Tema
- Classic Tema
- Pragma Tema
- Health Sciences Tema
- Immersion Tema

Eklenti çıktısını kendisi yerleştiren temalarda temanın düzeni korunur.

Sürüm geçmişi için [CHANGELOG.md](CHANGELOG.md) dosyasına bakın.

## Lisans

Bu eklenti GNU Genel Kamu Lisansı v3.0 ile lisanslanmıştır.

## Yazar

**Kerim Sarıgül**

## Destek

Hata raporları ve özellik istekleri için lütfen GitHub Issues sayfasını kullanın.
