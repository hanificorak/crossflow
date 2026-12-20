# CrossFlow

Küçük bir işletmenin aylık gelirini, giderini, taksitlerini ve stoğunu tek yerde tutan, kendi sunucunuzda çalışan uygulama.
Sınır ötesiyle de çalışan işletmeler için tasarlandı (ör. yurt dışındaki bir mağazanın kendi ülkesinden mal alması):
para birimlerini ayrı tutar, hiçbir yerde birbirine eklemez.

[English](../README.md)

![Özet](screenshots/summary.png)

## Özellikler

- **Bölümler**: gelirler, giderler, diğer giderler ve adı değiştirilebilen ya da gizlenebilen iki sınır ötesi bölüm.
- **Ay seçimi**: üstteki ay şeridi; tüm liste ve toplamlar seçili aya göre gelir.
- **Para birimleri**: `.env` içinde istenen ISO kodları (varsayılan USD ve EUR). Toplamlar her birim için ayrıdır.
- **Taksitler**: işletmenin aylık ödediği borçlar (araç, makine). Her taksit ödendi/ödenmedi işaretlenir; gecikenler sonraki aylarda da görünür.
- **Envanter**: adet, alış ve satış fiyatıyla ürünler; hızlı +1 / −1 stok düğmeleri.
- **Kullanıcılar ve loglar**: bir yönetici, istenen sayıda personel. Her değişiklik eski ve yeni değeriyle loglanır; loglar değiştirilemez ve silinemez.
- **Güvenli silme**: silme işlemi `.env` içindeki şifreyi sorar; silinen kayıtlar veritabanında kalır.
- **Uygulama olarak yükleme**: ana ekrana veya masaüstüne eklenir; bağlantı yokken bilgilendirme sayfası gösterir.
- **İngilizce, Türkçe ve Almanca**: her kullanıcı kendi cihazında dil seçer; sayılar ve tarihler dile uygun yazılır.

## Kurulum

Docker ve Compose gerekir.

```sh
git clone https://github.com/hanificorak/crossflow.git
cd crossflow
cp .env.example .env
```

`.env` içinde şunları doldurun:

| Ayar | Açıklama |
|---|---|
| `APP_KEY` | `echo "base64:$(openssl rand -base64 32)"` çıktısı |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | İlk açılışta oluşturulan yönetici |
| `DELETE_PASSWORD` | Bir şey silinmeden önce sorulan şifre |
| `DB_PASSWORD`, `DB_ROOT_PASSWORD` | Uzun, rastgele değerler |

Türkçe arayüz için `APP_LOCALE=tr`, `APP_TIMEZONE=Europe/Istanbul`, TL ve Euro için `CURRENCIES=TRY,EUR` yazın. Sonra:

```sh
docker compose up -d --build
```

http://localhost:8090 adresinden giriş yapın. Boş bir kurulumu örnek verilerle denemek için:

```sh
docker compose exec -u www-data app php artisan crossflow:demo
```

Bu komut yalnızca hiç kayıt, taksit ve ürün yokken çalışır; hiçbir şeyi silmez.

## Ayarlar

Tüm ayarlar `.env` dosyasındadır. Değişiklikten sonra uygulamayı yeniden oluşturun:

```sh
docker compose up -d --force-recreate app
```

| Ayar | Varsayılan | |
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

`ADMIN_*` yalnızca hiç kullanıcı yokken kullanılır. İlk girişten sonra `ADMIN_PASSWORD` satırını boşaltabilirsiniz.

HTTPS ile yayınlarken `SESSION_SECURE_COOKIE=true` yapın; reverse proxy varsa `TRUSTED_PROXIES` alanına IP'sini yazın,
yoksa loglarda ziyaretçinin değil proxy'nin IP'si görünür. Örnek nginx ayarı İngilizce README'de.

## Yedek

Her `docker compose up` sırasında, veritabanı güncellenmeden önce `backups/` klasörüne tam yedek alınır; yedek alınamazsa
uygulama başlamaz. Her gece `BACKUP_TIME` saatinde de yedek alınır. Eski yedekler otomatik silinmez ve aynı makinededir:
`backups/` klasörünü düzenli olarak başka bir yere kopyalayın. Hemen yedek almak için:

```sh
docker compose run --rm backup
```

> `docker compose down -v` veritabanını tamamen siler. Durdurmak için `docker compose stop` kullanın.

## Güncelleme

```sh
git pull
docker compose up -d --build
```

## Testler

```sh
docker compose run --rm --build test
```

Testler bellekteki SQLite ile, ağı kapalı ayrı bir konteynerde çalışır; gerçek veritabanına erişemez.

## Lisans

MIT, bkz. [LICENSE](../LICENSE). Pakette gelen Poppins yazı tipi SIL Open Font License ile lisanslıdır.
