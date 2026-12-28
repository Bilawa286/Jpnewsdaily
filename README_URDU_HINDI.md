# JP News Daily (jpnewsdaily.com) — Render Free Plan Par Deploy Karne Ka Mukammal Guide (Urdu / Hindi)

Assalam-o-Alaikum / Namaste!
Ye ZIP file aapki **100% Japanese-language WordPress News Website (JPニュースデイリー)** hai — Yahoo! Japan News ke modern 3-column design, moving hero carousel, breaking news ticker, aur photo gallery ke saath bilkul tayyar.

Neeche step-by-step aasaan tareeqa likha hai jisse aap khud apni website **Render Free Hobby Plan** par live kar sakte hain.

---

## Step 1: ZIP File Unzip Karein aur GitHub Par Upload Karein

1. Apne laptop ya phone par **`jpnewsdaily-wordpress.zip`** ko unzip (extract) karein.
   - Unzip karne ke baad aapko ye main files nazar aayengi: `Dockerfile`, `render.yaml`, `docker-entrypoint-wp.sh`, `seed-content.php`, aur `wp-content/` folder.
2. [github.com](https://github.com/) par sign in karein aur **New Repository** banayein (maslan naam rakhein: `jpnewsdaily-wp`).
3. Saari extracted files aur `wp-content/` folder ko apni nayi GitHub repository ke **root** mein upload / push kar dein (dhyan rakhein ke `Dockerfile` bilkul root folder mein ho, kisi extra nested folder ke andar na ho).

---

## Step 2: Render Par Free Web Service Banayein (Docker Runtime)

1. [dashboard.render.com](https://dashboard.render.com/) par login karein.
2. Upar **New +** button par click karein aur **Web Service** select karein.
3. Apni GitHub repository (`jpnewsdaily-wp`) ko connect karein.
4. Settings mein ye options check karein:
   - **Name:** `jpnewsdaily` (ya apni pasand ka naam)
   - **Runtime:** **Docker** select karein *(Render khud `Dockerfile` detect kar lega — koi manual Build Command ya Start Command daalne ki zaroorat NAHI hai!)*
   - **Instance Type / Plan:** **Free** ($0/month)

---

## Step 3: Environment Variables Set Karein

Render ke **Environment Variables** section mein neeche diye gaye variables add karein:

| Key | Value (Example) | Zaroori Hai? |
|---|---|---|
| `WP_ADMIN_USER` | `admin` | Haan (Admin login username) |
| `WP_ADMIN_PASSWORD` | `ApnaStrongPassword2026!` | Haan (Admin login password) |
| `WP_ADMIN_EMAIL` | `admin@jpnewsdaily.com` | Haan (Aapka email) |
| `WP_HOME` | *(Shuru mein khali chhor dein)* | Baad mein domain lagate waqt |
| `WP_SITEURL` | *(Shuru mein khali chhor dein)* | Baad mein domain lagate waqt |

**Note:** Jab tak `WP_HOME` aur `WP_SITEURL` khali hain, website automatically aapke Render URL (maslan `https://jpnewsdaily.onrender.com`) par chalegi.

Ab **Deploy Web Service** button par click karein!
Pehli baar Docker image build hone mein **3 se 5 minute** lagenge. Jab status **Live** ho jaye, aapki website 100% Japanese language mein 14 sample news articles, tasveeron aur comments ke saath khul jayegi!

- **Website:** `https://aapka-service-name.onrender.com/`
- **WordPress Admin Panel:** `https://aapka-service-name.onrender.com/wp-admin/`

---

## Step 4: Database Ke Baare Mein Zaroori Baat (SQLite vs Permanent MySQL)

### 1) Abhi Turant Chalane Ke Liye (Zero Setup — Built-in SQLite)
- Is project mein official WordPress **SQLite Database Integration** pehle se built-in hai.
- Yani aapko abhi koi external database banaye baghair site **100% live** test karne ka mauqa milta hai.
- **Zaroori Warning:** Render Free plan par server ki local disk restart/redeploy par reset ho jati hai. Isliye SQLite sirf testing/demo ke liye best hai — jab aap rozana nayi news publish karna shuru karein, to neeche diya gaya Free MySQL connect kar lein taake aapke articles aur comments hamesha mehfooz rahein.

### 2) Permanent Production Storage Ke Liye (Free MySQL)
- **Honest Note:** WordPress natively **MySQL / MariaDB** use karta hai (Neon ya Supabase ka PostgreSQL directly WordPress ke sath kaam nahi karta).
- Isliye permanent free database ke liye aap **TiDB Cloud (Serverless Free Tier)** ya **Aiven Free MySQL** par 2 minute mein free MySQL database bana sakte hain.
- Database banne ke baad, Render -> **Environment** mein sirf ye 5 variables add kar dein aur **Save Changes** kar dein:

| Key | Value |
|---|---|
| `WORDPRESS_DB_HOST` | `aapka-mysql-host:4000` (ya port 3306) |
| `WORDPRESS_DB_NAME` | `jpnewsdaily` |
| `WORDPRESS_DB_USER` | `aapka-db-username` |
| `WORDPRESS_DB_PASSWORD` | `aapka-db-password` |
| `WORDPRESS_DB_SSL` | `true` *(TiDB Cloud aur Aiven ke liye `true` rakhein)* |

Jaise hi `WORDPRESS_DB_HOST` set hoga, website khud-ba-khud SQLite chhor kar aapke permanent MySQL database par shift ho jayegi!

---

## Step 5: Baad Mein `jpnewsdaily.com` Domain Kaise Connect Karein

Jab aap `jpnewsdaily.com` khareed lein:
1. Render Dashboard -> apni **jpnewsdaily** service -> **Settings** -> **Custom Domains** par jayein.
2. **Add Custom Domain** par click karein aur `jpnewsdaily.com` (aur `www.jpnewsdaily.com`) add karein.
3. Render aapko DNS records (CNAME / A record) dega — wo apne domain registrar (Spaceship, Porkbun, ya Cloudflare) ke DNS settings mein add kar dein.
4. Jab Render par HTTPS certificate **Verified** ho jaye, to Render -> **Environment** mein ye dono variables set kar dein:
   - `WP_HOME` = `https://jpnewsdaily.com`
   - `WP_SITEURL` = `https://jpnewsdaily.com`
5. **Save Changes** karein — sirf 10 second mein aapki poori website `https://jpnewsdaily.com` par shift ho jayegi!

---

## Step 6: Theme Aur Design Customization

- Is ZIP mein hamari custom modern Japanese news theme **`JPニュースデイリー` (`jpnewsdaily`)** pehle se installed aur auto-activated hai:
  - 100% Japanese frontend UI (zero English text)
  - Moving Ken Burns hero carousel + Breaking News (`速報`) ticker + Interactive Photo Gallery (`フォトギャラリー`)
  - Yahoo! Japan News style Top Headlines (`主要トピックス`) + Trending Ranking (`アクセスランキング`) + Category Sections
- Agar aap kabhi koi aur Japanese-ready theme (jaise **News Portal** ya **Jannah**) try karna chahein:
  1. `https://aapki-site/wp-admin/` mein login karein.
  2. Left menu mein **外観 (Appearance)** -> **テーマ (Themes)** -> **新しいテーマを追加 (Add New)** par jayein.
  3. Apni pasand ki theme search ya upload karke **有効化 (Activate)** kar dein.
