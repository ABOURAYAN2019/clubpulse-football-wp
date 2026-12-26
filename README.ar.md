<div dir="rtl" align="right">

# ClubPulse Football — إضافة ووردبريس مفتوحة المصدر

[![License](https://img.shields.io/badge/License-Apache_2.0-0E7C42.svg)](LICENSE)
[![WordPress](https://img.shields.io/badge/WordPress-6.2_--_6.8%2B-21759B.svg)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.4_--_8.3-777BB4.svg)](https://www.php.net/)
[![CI](https://github.com/ABOURAYAN2019/clubpulse-football-wp/actions/workflows/ci.yml/badge.svg)](https://github.com/ABOURAYAN2019/clubpulse-football-wp/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/ABOURAYAN2019/clubpulse-football-wp?color=0E7C42)](https://github.com/ABOURAYAN2019/clubpulse-football-wp/releases)

**[English](README.md)** · **[Français](README.fr.md)** · **[العربية](README.ar.md)**

حوّل **أي موقع ووردبريس** إلى مركز رياضي متكامل بثلاث لغات: **العربية (RTL)**، **الفرنسية (LTR)**، و**الإنجليزية (LTR)**. اختر ناديك أو بطولتك من القائمة أو عبر البحث العالمي، وحدد **وضع التحديث** (**تخزين MySQL** أو **اتصال مباشر Live**)، ثم أنشئ **ويدجت، كتل Gutenberg، أكواد مختصرة، وصفحات جاهزة** متجاوبة مع أي قالب.

![معاينة إضافة ClubPulse Football](docs/assets/preview-showcase.png)

## أبرز المميزات

- **ثلاث لغات أصلية (AR / FR / EN)**: توافق تلقائي مع لغة الموقع أو اختيار يدوي مع دعم كامل لـ **RTL/LTR** وبيانات مترجمة (`langId` 27 / 15 / 1).
- **اختيار أي فريق أو بطولة عالميا**: 17 بطولة جاهزة (البطولة الاحترافية القسم 1 و2، الدوري الإنجليزي، الإسباني، الفرنسي، الإيطالي، الألماني، دوري أبطال أوروبا، دوري أبطال إفريقيا، دوري روشن السعودي، الدوري المصري، الأمريكي...) + **بحث فوري عن أي نادي**.
- **وضعان لتحديث البيانات**:
  1. **تخزين الموقع (MySQL — موصى به)**: صفر طلبات خارجية أثناء تصفح الزوار، مزامنة تلقائية يومية/كل 6 ساعات/كل ساعتين عبر WP-Cron أو **cPanel Cron**، إعادة محاولة بعد 30 دقيقة عند الخطأ، وزر **جلب عبر المتصفح** كحل احتياطي.
  2. **اتصال مباشر (Live 365Scores)**: كاش مؤقت ذكي (2–120 دقيقة، دقيقتان أثناء المباريات الحية) مع نسخة احتياطية تلقائية في MySQL.
- **مولّد صفحات بنقرة واحدة**: إنشاء صفحات *مركز المباريات*، *جدول الترتيب*، *المباريات القادمة*، و*آخر النتائج* بدون تكرار.
- **متجاوب مع أي قالب**: وضع تلقائي / فاتح / داكن يعمل بسلاسة مع Astra، GeneratePress، Kadence، Jannah، OceanWP، Elementor وقوالب الكتل.
- **دقة كاملة للنتائج في RTL**: عدم انقلاب نتيجة المضيف/الضيف في العربية مع أيقونات SVG واضحة للفوز/التعادل/الخسارة.

## التثبيت السريع (3 خطوات)

1. حمّل ملف **`clubpulse-football.zip`** من [أحدث إصدار على GitHub](https://github.com/ABOURAYAN2019/clubpulse-football-wp/releases/latest).
2. من لوحة ووردبريس: **إضافات > أضف جديد > رفع إضافة**، اختر الملف ثم اضغط **تفعيل**.
3. افتح **ClubPulse** من القائمة الجانبية → اختر **اللغة**، **البطولة / النادي**، و**وضع التحديث** → أنشئ صفحاتك أو أضف الويدجت إلى القائمة الجانبية.

## الأكواد المختصرة (Shortcodes)

</div>

```text
[clubpulse_hub default_tab="standings" standings_limit="8" matches_limit="5" team_only="1"]
[clubpulse_standings mode="full" limit="0" show_summary="1" show_legend="1"]
[clubpulse_fixtures team_only="1" limit="5"]
[clubpulse_results team_only="1" limit="5"]
```

<div dir="rtl" align="right">

## الرخصة والمساهمة
هذا المشروع مفتوح المصدر تحت رخصة **[Apache License 2.0](LICENSE)** (متاح للاستخدام الشخصي والمجتمعي والتجاري).

إذا ساعدتك إضافة **ClubPulse Football** في موقعك، لا تنسَ دعم المشروع بوضع **نجمة (Star)** على GitHub ومشاركته مع مجتمع ووردبريس!

</div>
