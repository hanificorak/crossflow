<div align="center">

<img src="icon.png" width="96" height="96" alt="CrossFlow simgesi">

# CrossFlow

**Küçük işletmeler için gelir, gider, taksit ve stok takibi: tek uygulama, kendi sunucunuzda.**

Parası sınır ötesine de akan işletmeler için tasarlandı: her para birimi ayrı tutulur, farklı birimler hiçbir yerde toplanmaz.

[![Tests](https://github.com/hanificorak/crossflow/actions/workflows/tests.yml/badge.svg)](https://github.com/hanificorak/crossflow/actions/workflows/tests.yml)
[![License: MIT](https://img.shields.io/badge/license-MIT-f6bd60.svg)](../LICENSE)
![PHP 8.5](https://img.shields.io/badge/PHP-8.5-777BB4?logo=php&logoColor=white)
![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-ready-2496ED?logo=docker&logoColor=white)
<br>
[![GitHub stars](https://img.shields.io/github/stars/hanificorak/crossflow?style=social)](https://github.com/hanificorak/crossflow/stargazers)
[![Follow @hanificorak](https://img.shields.io/github/followers/hanificorak?label=Follow&style=social)](https://github.com/hanificorak)

[Kurulum](#kurulum) · [Özellikler](#özellikler) · [Ekran görüntüleri](#ekran-görüntüleri) · [Ayarlar](#ayarlar) · [Detaylı rehber](https://guncelkod.com/articles/acik-kaynak/acik-kaynak-gelir-gider-ve-stok-takip-uygulamasi-crossflow-ozellikler-ve-docker-ile-kurulum) · [English](../README.md)

</div>

> [!TIP]
> **CrossFlow işinize yaradı mı?** Depoya [⭐ yıldız verin](https://github.com/hanificorak/crossflow/stargazers); projenin başkalarına ulaşmasını sağlar.
> Yeni sürümler ve projeler için GitHub'da [@hanificorak'ı takip edin](https://github.com/hanificorak). Yazılımla ilgili güncel içerikler için **[guncelkod.com](https://guncelkod.com)** adresini ziyaret edin.

<p align="center">
  <img src="screenshots/summary.png" alt="CrossFlow özet sayfası">
</p>

## İçindekiler

- [Neden CrossFlow](#neden-crossflow)
- [Özellikler](#özellikler)
- [Ekran görüntüleri](#ekran-görüntüleri)
- [Kullanılan teknolojiler](#kullanılan-teknolojiler)
- [Kurulum](#kurulum)
- [Ayarlar](#ayarlar)
- [Canlı ortamda çalıştırma](#canlı-ortamda-çalıştırma)
- [Diller](#diller)
- [Yedek ve güncelleme](#yedek-ve-güncelleme)
- [Geliştirme](#geliştirme)
- [Hesaplama kuralları](#hesaplama-kuralları)
- [Güvenlik](#güvenlik)
- [Katkıda bulunma](#katkıda-bulunma)
- [Projeyi destekleyin](#projeyi-destekleyin)
- [Lisans](#lisans)

## Neden CrossFlow

Küçük mağazalar parasını çoğunlukla bir Excel tablosunda tutar; ta ki tabloyu birkaç kişi düzenleyene ve aynı sütuna birkaç para birimi girene kadar.
CrossFlow o tablonun yerini alır:

- **Ayın tamamı tek yerde.** Gelir, gider, ödenecek taksitler ve stok, hepsi seçili aya göre.
- **Para birimleri ayrı kalır.** Kendi ülkesinden mal alan yurt dışındaki bir mağaza, her para biriminin bakiyesini ayrı görür; karışık bir toplam görmez.
- **Her değişikliğin sahibi belli.** Her ekleme, düzenleme ve silme; kimin yaptığı, eski ve yeni değeriyle loglanır. Loglar değiştirilemez.
- **Verileriniz sizde kalır.** Docker ile kendi sunucunuzda çalışır, veritabanı otomatik yedeklenir.

## Özellikler

**Para**
- Beş bölüm: gelirler, giderler, diğer giderler ve her dilde ayrı adlandırılabilen ya da gizlenebilen iki **sınır ötesi bölüm** (ör. *Türkiye'den Gelirler* ve *Türkiye'ye Giderler*).
- ISO koduyla istenen **para birimleri** (`USD,EUR`, `TRY,EUR`, `GBP,CHF`…). Toplamlar, grafikler ve bakiyeler her birim için ayrıdır.
- Üstte **ay şeridi**; tüm listeler, toplamlar ve grafikler seçili aya göre gelir.
- Bölüm başına **kategoriler**, kategori dağılımı ve son altı ayın gelir/gider grafiği.

**Taksitler**
- İşletmenin aylık ödediği borçlar (teslimat aracı, atölye makinesi); her ay için bir taksit.
- Her taksit **ödendi / ödenmedi** işaretlenir; gecikenler ödenene kadar sonraki aylarda da görünür.
- Tutar değişikliği yalnızca ödenmemiş taksitlere uygulanır.

**Envanter**
- Kod, kategori, adet, alış ve satış fiyatıyla ürünler.
- Hızlı **+1 / −1** stok düğmeleri, stok değeri, arama ve kategori filtresi. Stok sıfırın altına düşmez.

**Ekip ve denetim**
- Bir yönetici, istenen sayıda personel hesabı.
- Eksiksiz **işlem logu**: girişler, hatalı girişler, eklemeler, eski ve yeni değerli düzenlemeler, silmeler, ödemeler ve stok değişiklikleri.
- **Şifreli silme**: her silme `.env` içindeki ayrı bir şifreyi sorar, deneme sayısı sınırlıdır ve kayıt veritabanında kalır.

**Her yerde**
- **İngilizce, Türkçe ve Almanca**. Her kullanıcı kendi cihazında dil seçer; sayılar, tarihler ve tutarlar o dile göre yazılır (`1.250,50 €`, `$1,250.50`).
- Önce **mobil** için tasarlandı, masaüstünde de çalışır; telefona ve bilgisayara **uygulama olarak yüklenir**, bağlantı yokken bilgilendirme sayfası gösterir.
- Kendi **markanız**: ad, logo yazısı ve uygulama simgesi `.env` dosyasından gelir.

## Ekran görüntüleri

<table>
  <tr>
    <td width="50%"><img src="screenshots/installments.png" alt="Taksitler"><p align="center"><sub>Taksitler: ödenen, ödenmeyen ve geciken</sub></p></td>
    <td width="50%"><img src="screenshots/inventory.png" alt="Envanter"><p align="center"><sub>Hızlı stok düğmeleriyle envanter</sub></p></td>
  </tr>
  <tr>
    <td width="50%"><img src="screenshots/logs.png" alt="İşlem logu"><p align="center"><sub>Eski ve yeni değerleriyle işlem logu</sub></p></td>
    <td width="50%"><img src="screenshots/login.png" alt="Giriş"><p align="center"><sub>Dil seçicili giriş ekranı</sub></p></td>
  </tr>
</table>

<p align="center">
  <img src="screenshots/mobile-summary.png" width="250" alt="Telefonda özet">
  &nbsp;
  <img src="screenshots/mobile-new-entry.png" width="250" alt="Telefonda yeni kayıt">
  &nbsp;
  <img src="screenshots/mobile-menu.png" width="250" alt="Telefonda menü">
</p>

<sub>Ekran görüntüleri İngilizce arayüzden ve örnek verilerden alınmıştır.</sub>

## Kullanılan teknolojiler

| Katman | Teknoloji |
|---|---|
| Sunucu tarafı | PHP 8.5 üzerinde [Laravel 13](https://laravel.com) |
| Veritabanı | MySQL 8.4 |
| Arayüz | Blade, [Tailwind CSS 4](https://tailwindcss.com) ve az miktarda saf JavaScript (çatı yok) |
| Çalıştırma | Docker Compose: uygulama (Apache), veritabanı, yedek ve gece yedeği konteynerleri |
| Testler | Bellekteki SQLite ile, ağı kapalı ayrı bir konteynerde PHPUnit |

## Kurulum

> [!NOTE]
> Özellikleri, kurulumu ve kullanımı adım adım anlatan **Türkçe rehber** guncelkod.com'da: [Açık kaynak gelir gider ve stok takip uygulaması CrossFlow: özellikler ve Docker ile kurulum](https://guncelkod.com/articles/acik-kaynak/acik-kaynak-gelir-gider-ve-stok-takip-uygulamasi-crossflow-ozellikler-ve-docker-ile-kurulum).

Yalnızca **Docker ve Compose** gerekir.

```sh
git clone https://github.com/hanificorak/crossflow.git
cd crossflow
cp .env.example .env
```

`.env` içinde şunları doldurun:

| Ayar | Ne yazılır |
|---|---|
| `APP_KEY` | `echo "base64:$(openssl rand -base64 32)"` çıktısı |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | İlk açılışta oluşturulan yönetici |
| `DELETE_PASSWORD` | Bir şey silinmeden önce sorulan şifre |
| `DB_PASSWORD`, `DB_ROOT_PASSWORD` | Uzun, rastgele değerler |

Türkçe arayüz için `APP_LOCALE=tr`, `APP_TIMEZONE=Europe/Istanbul`, TL ve Euro için `CURRENCIES=TRY,EUR` yazın. Sonra başlatın:

```sh
docker compose up -d --build
```

**http://localhost:8090** adresini açıp yönetici hesabıyla giriş yapın.

**Önce kurcalamak mı istiyorsunuz?** Boş bir kuruluma örnek veri yükleyin:

```sh
docker compose exec -u www-data app php artisan crossflow:demo
```

Bu komut altı aylık kayıt, taksit planları ve ürünler ekler. Yalnızca hiç kayıt, taksit ve ürün yokken çalışır; hiçbir şeyi silmez.

## Ayarlar

Tüm ayarlar `.env` dosyasındadır. Değişiklikten sonra uygulama konteynerini yeniden oluşturun:

```sh
docker compose up -d --force-recreate app
```

| Ayar | Varsayılan | Açıklama |
|---|---|---|
| `APP_NAME` | `CrossFlow` | Tarayıcı sekmesindeki ve yüklenen uygulamadaki ad |
| `APP_SHORT_NAME` | `APP_NAME` | Ana ekran simgesinin altındaki ad |
| `LOGO_TEXT`, `LOGO_SUBTEXT` | `APP_SHORT_NAME`, yok | Logo yazısı; alt yazı küçük ve aralıklı yazılır |
| `ICON_LETTER` | `LOGO_TEXT`'in ilk harfi | Uygulama simgesindeki harf |
| `APP_LOCALE` | `en` | Varsayılan dil: `en`, `tr` veya `de`. Loglar bu dilde yazılır |
| `APP_LOCALES` | `en,tr,de` | Dil seçicide sunulan diller; tek dil yazılırsa seçici gizlenir |
| `APP_TIMEZONE` | `UTC` | Gece yedeğinin saati de buna göredir |
| `CURRENCIES` | `USD,EUR` | ISO 4217 kodları; ilki formlarda varsayılandır |
| `CROSS_BORDER` | `true` | `false` iki sınır ötesi bölümü gizler |
| `CROSS_INCOME_LABEL`, `CROSS_EXPENSE_LABEL` | "Yurt dışından gelirler / Yurt dışına giderler" | Bu bölümlerin tüm dillerdeki adı, ör. "Türkiye'den Gelirler" |
| `CROSS_INCOME_LABEL_EN`, `_TR`, `_DE` (ve `CROSS_EXPENSE_LABEL_…`) | yok | Tek bir dildeki ad, ör. `CROSS_INCOME_LABEL_DE="Einnahmen aus der Türkei"` |
| `APP_PORT` | `8090` | Reverse proxy arkasında `127.0.0.1:8090` |
| `BACKUP_TIME` | `03:30` | Gece yedeğinin saati |
| `COMPOSE_PROJECT_NAME` | `crossflow` | Aynı sunucuda birden fazla kopya için; her ad kendi veritabanı birimini kullanır |

`ADMIN_*` yalnızca hiç kullanıcı yokken kullanılır. İlk girişten sonra `ADMIN_PASSWORD` satırını boşaltabilirsiniz; şifreler uygulamadan değiştirilir.

<details>
<summary><b>Örnek: Türkiye'den mal alan Almanya'daki bir mağaza</b></summary>

```dotenv
APP_NAME="Örnek Mobilya"
LOGO_TEXT=Örnek
LOGO_SUBTEXT=mobilya
APP_LOCALE=tr
APP_TIMEZONE=Europe/Berlin
CURRENCIES=EUR,TRY
CROSS_INCOME_LABEL_TR="Türkiye'den Gelirler"
CROSS_EXPENSE_LABEL_TR="Türkiye'ye Giderler"
CROSS_INCOME_LABEL_DE="Einnahmen aus der Türkei"
CROSS_EXPENSE_LABEL_DE="Ausgaben in die Türkei"
CROSS_INCOME_LABEL_EN="Income from Türkiye"
CROSS_EXPENSE_LABEL_EN="Expenses to Türkiye"
```

</details>

## Canlı ortamda çalıştırma

Uygulamayı `APP_PORT=127.0.0.1:8090` ile yalnızca sunucunun kendisine açın, önüne HTTPS'li bir reverse proxy koyun ve şunları ayarlayın:

- `APP_URL`: sitenin genel adresi,
- `SESSION_SECURE_COOKIE=true`,
- `TRUSTED_PROXIES`: proxy'nin IP'si (ör. Docker köprü ağ geçidi); yoksa loglarda ziyaretçinin değil proxy'nin IP'si görünür.

En sade nginx ayarı (HTTPS için Certbot ya da kendi sertifikanızı ekleyin):

```nginx
server {
    server_name finans.ornek.com;

    location / {
        proxy_pass http://127.0.0.1:8090;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}
```

## Diller

Arayüz **İngilizce, Türkçe ve Almanca** gelir. Varsayılan dili `APP_LOCALE` belirler; her kullanıcı giriş ekranından ya da menüden dil değiştirebilir, seçim o cihazda hatırlanır.

- Tutarlar, sayılar ve tarihler seçili dile göre yazılır.
- Loglar her zaman varsayılan dilde yazılır; tüm ekip aynı geçmişi okur.
- Bir metnin Türkçe ya da Almanca çevirisi eksikse test başarısız olur.

**Yeni dil eklemek:** `lang/<kod>.json`, `lang/<kod>/validation.php` ve `lang/<kod>/defaults.php` (ilk kurulumda eklenen kategoriler) dosyalarını ekleyin, dilin adını `App\Support\Language::NAMES` içine yazın. Yeni dil içeren pull request'ler memnuniyetle karşılanır.

## Yedek ve güncelleme

Her `docker compose up` sırasında, veritabanı güncellenmeden **önce** `backups/` klasörüne tam yedek alınır; yedek alınamazsa uygulama başlamaz. Her gece `BACKUP_TIME` saatinde de yedek alınır.

Eski yedekler otomatik silinmez ve aynı makinededir: `backups/` klasörünü düzenli olarak başka bir yere kopyalayın. Hemen yedek almak için:

```sh
docker compose run --rm backup
```

Güncellemek için:

```sh
git pull
docker compose up -d --build
```

> [!WARNING]
> `docker compose down -v` veritabanını tamamen siler. Durdurmak için `docker compose stop` kullanın.

## Geliştirme

Testler bellekteki SQLite ile, ağı kapalı ayrı bir konteynerde çalışır; gerçek veritabanına erişemez:

```sh
docker compose run --rm --build test
```

GitHub Actions aynı testleri `main` dalına yapılan her gönderimde ve her pull request'te çalıştırır.

```
app/
  Enums/          Section (gelirler, giderler, …) ve Role
  Http/           controller'lar ve middleware (silme şifresi, dil, erişim)
  Models/         kayıtlar, taksitler, envanter, kategoriler, kullanıcılar, işlem logu
  Support/        Currency, Money, Format, Language, Month, uygulama simgesi
lang/             en, tr, de: arayüz metinleri, doğrulama mesajları, varsayılan kategoriler
resources/views/  Blade şablonları ve bileşenler
docker/           Apache, başlangıç ve yedek betikleri
tests/Feature/    özellik testleri
```

Arayüz metinleri `__()` ile İngilizce yazılır; Türkçe ve Almanca karşılıkları `lang/tr.json` ve `lang/de.json` dosyalarındadır.

## Hesaplama kuralları

- Farklı para birimleri hiçbir zaman toplanmaz.
- Ödenen taksit, ödendiği ayda değil vadesinin geldiği ayda gider sayılır.
- Kategoriler silinmez, yalnızca pasife alınır; eski kayıtlar kategorisini korur.
- Silinen kayıtlar listelerden ve toplamlardan çıkar ama veritabanında kalır.
- Tek bir yönetici vardır. Uygulamadan eklenen kullanıcılar personeldir; kullanıcıları yalnızca yönetici düzenler.
- Yöneticinin girişleri loglanmaz; hatalı girişler dahil diğer her şey loglanır.

## Güvenlik

Güvenlik açıklarını herkese açık bir issue ile değil, [GitHub'ın gizli güvenlik bildirimi](https://github.com/hanificorak/crossflow/security/advisories/new) ile iletin. Ayrıntılar ve uygulamanın aldığı önlemler için [SECURITY.md](../SECURITY.md) dosyasına bakın.

## Katkıda bulunma

Issue ve pull request'lere açığız. Pull request açmadan önce:

1. Testleri `docker compose run --rm --build test` ile çalıştırın.
2. Yeni arayüz metinlerini `__()` içine yazın ve Türkçe ile Almanca çevirilerini ekleyin.
3. Değişiklikleri odaklı tutun: her pull request'te tek bir özellik ya da düzeltme.

## Projeyi destekleyin

CrossFlow size zaman kazandırıyorsa birkaç saniyede destek olabilirsiniz:

- ⭐ **[Depoya yıldız verin](https://github.com/hanificorak/crossflow/stargazers)**; CrossFlow'un başkalarına ulaşmasını sağlar.
- 👤 Yeni sürümler ve projeler için GitHub'da **[@hanificorak'ı takip edin](https://github.com/hanificorak)**.
- 🌐 Yazılımla ilgili güncel içerikler için **[guncelkod.com](https://guncelkod.com)** adresini ziyaret edin.

## Lisans

[MIT Lisansı](../LICENSE) ile yayınlanmıştır. Ticari kullanım dahil dilediğiniz gibi kullanabilir, değiştirebilir ve dağıtabilirsiniz.
Pakette gelen Poppins yazı tipi SIL Open Font License ile lisanslıdır.
