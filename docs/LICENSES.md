# Nguồn và giấy phép

## 1. Mã nguồn và mô hình do nhóm phát triển

Mã nguồn của nhóm dùng [Apache-2.0](../LICENSE). Tệp mô hình là cơ sở dữ liệu SQLite chứa quy tắc mua cùng và số liệu làm căn cứ cho gợi ý.

| Thành phần | Nguồn và cách sử dụng | Giấy phép |
|---|---|---|
| [10 hóa đơn mẫu](../app-php/app/Console/Commands/SeedDemoInvoices.php) | Nhóm tạo để minh họa cặp Bàn chải và Kem đánh răng. | Mã tạo dữ liệu dùng Apache-2.0 |
| [Mô hình ngày 20/12/2026](../app-python/pretrained/online-retail-demo.gz) | Nhóm dùng [Python](../app-python/main.py) tính tần suất mua cùng từ 19.689 hóa đơn UCI và 10 hóa đơn mẫu. | [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/) cho phần thuộc quyền của nhóm |
| [Chỉ mục Embedding](../app-python/pretrained/embeddings-default.json.gz) | Nhóm tính sẵn độ tương đồng từ tên và danh mục sản phẩm bằng [`sentence-transformers/paraphrase-multilingual-MiniLM-L12-v2`](https://huggingface.co/sentence-transformers/paraphrase-multilingual-MiniLM-L12-v2) (Apache-2.0). | Apache-2.0 (model gốc), [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/) cho dữ liệu đầu ra |
| [Căn hộ và nội thất](3D_ASSET_MANIFEST.md) | Nhóm dựng bằng JavaScript và chụp ảnh xem trước từ ứng dụng | Apache-2.0 cho mã dựng hình |

**Mẫu ghi công khi chia sẻ lại mô hình** (bổ sung các thay đổi nếu có)

> [Mô hình gợi ý mua cùng](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5), Nhóm 5, bản 20/12/2026. Nhóm tính tần suất mua cùng từ [Online Retail](https://doi.org/10.24432/C5BW33) của Daqing Chen (UCI, 2015) và 10 hóa đơn mẫu. Mô hình và dữ liệu UCI đều dùng [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/).

## 2. Dữ liệu bên thứ ba

| Thành phần | Nguồn và cách sử dụng | Giấy phép |
|---|---|---|
| [Online Retail](https://doi.org/10.24432/C5BW33), Daqing Chen, UCI, 2015 | Tạo danh mục và huấn luyện mô hình. Nhóm bỏ cột `CustomerID`, giữ 541.909 dòng. Xem [hướng dẫn dữ liệu](../dataset/README.md). | [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/) |

## 3. Thư viện bên thứ ba

### Thư viện giao diện

| Thành phần | Nguồn và cách sử dụng | Giấy phép |
|---|---|---|
| [Chart.js 4.4.3](https://www.npmjs.com/package/chart.js/v/4.4.3) | [Biểu đồ quản trị](../app-php/resources/views/admin/index.blade.php), [bản cục bộ](../app-php/public/chart.js/chart.umd.js) | [MIT](../app-php/public/chart.js/LICENSE.md) |
| [Three.js 0.180.0](https://github.com/mrdoob/three.js/tree/r180) | [Thư viện 3D](../app-php/public/living/lib/) và các tiện ích thu gọn bằng [esbuild 0.25.12](https://www.npmjs.com/package/esbuild/v/0.25.12) (MIT) | [MIT](../app-php/public/living/lib/LICENSE) |

### Python

[FastAPI, Uvicorn, python-dotenv, fastembed và numpy](../app-python/requirements.txt) phục vụ API gợi ý, tính chỉ mục Embedding và đọc cấu hình. Bảng ghi phiên bản đã cài trong môi trường phát triển. Các phụ thuộc gián tiếp có thể thay đổi khi cài lại.

| Gói và nguồn | Phiên bản | Giấy phép |
|---|---|---|
| [annotated-doc](https://pypi.org/project/annotated-doc/0.0.7/) | 0.0.7 | MIT |
| [annotated-types](https://pypi.org/project/annotated-types/0.8.0/) | 0.8.0 | MIT |
| [anyio](https://pypi.org/project/anyio/4.16.0/) | 4.16.0 | MIT |
| [click](https://pypi.org/project/click/8.5.1/) | 8.5.1 | BSD-3-Clause |
| [fastapi](https://pypi.org/project/fastapi/0.168.1/) | 0.168.1 | MIT |
| [fastembed](https://pypi.org/project/fastembed/0.10.0/) | 0.10.0 | Apache-2.0 |
| [h11](https://pypi.org/project/h11/0.16.0/) | 0.16.0 | MIT |
| [idna](https://pypi.org/project/idna/3.22/) | 3.22 | BSD-3-Clause |
| [numpy](https://pypi.org/project/numpy/2.5.5/) | 2.5.5 | BSD-3-Clause |
| [opentelemetry-api](https://pypi.org/project/opentelemetry-api/1.46.2/) | 1.46.2 | Apache-2.0 |
| [pydantic](https://pypi.org/project/pydantic/2.14.4/) | 2.14.4 | MIT |
| [pydantic_core](https://pypi.org/project/pydantic_core/2.50.5/) | 2.50.5 | MIT |
| [python-dotenv](https://pypi.org/project/python-dotenv/1.2.4/) | 1.2.4 | BSD-3-Clause |
| [starlette](https://pypi.org/project/starlette/1.10.0/) | 1.10.0 | BSD-3-Clause |
| [typing_extensions](https://pypi.org/project/typing_extensions/4.16.0/) | 4.16.0 | PSF-2.0 |
| [typing-inspection](https://pypi.org/project/typing-inspection/0.4.5/) | 0.4.5 | MIT |
| [uvicorn](https://pypi.org/project/uvicorn/0.58.0/) | 0.58.0 | BSD-3-Clause |

### Công cụ JavaScript và CSS

[package.json](../app-php/package.json) khai báo các khoảng phiên bản dùng để phát triển và xây dựng giao diện. Kho chưa có tệp khóa phiên bản npm.

| Gói và nguồn | Phiên bản | Giấy phép |
|---|---|---|
| [@tailwindcss/vite](https://www.npmjs.com/package/@tailwindcss/vite) | `^4.0.0` | MIT |
| [axios](https://www.npmjs.com/package/axios) | `^1.7.4` | MIT |
| [concurrently](https://www.npmjs.com/package/concurrently) | `^9.0.1` | MIT |
| [laravel-vite-plugin](https://www.npmjs.com/package/laravel-vite-plugin) | `^1.2.0` | MIT |
| [tailwindcss](https://www.npmjs.com/package/tailwindcss) | `^4.0.0` | MIT |
| [vite](https://www.npmjs.com/package/vite) | `^6.0.11` | MIT |

### PHP

Laravel xử lý trang web, tài khoản và đơn hàng. OpenSpout đọc bảng tính. [composer.json](../app-php/composer.json) liệt kê các gói trực tiếp. Bảng ghi phiên bản và giấy phép của cả phụ thuộc trực tiếp và gián tiếp theo [composer.lock](../app-php/composer.lock).

#### Ứng dụng

| Gói và nguồn | Phiên bản | Giấy phép |
|---|---|---|
| [brick/math](https://packagist.org/packages/brick/math) | 0.14.8 | MIT |
| [carbonphp/carbon-doctrine-types](https://packagist.org/packages/carbonphp/carbon-doctrine-types) | 3.2.1 | MIT |
| [dflydev/dot-access-data](https://packagist.org/packages/dflydev/dot-access-data) | v3.0.3 | MIT |
| [doctrine/inflector](https://packagist.org/packages/doctrine/inflector) | 2.1.1 | MIT |
| [doctrine/lexer](https://packagist.org/packages/doctrine/lexer) | 3.0.3 | MIT |
| [dragonmantank/cron-expression](https://packagist.org/packages/dragonmantank/cron-expression) | v3.6.1 | MIT |
| [egulias/email-validator](https://packagist.org/packages/egulias/email-validator) | 4.0.5 | MIT |
| [fruitcake/php-cors](https://packagist.org/packages/fruitcake/php-cors) | v1.4.0 | MIT |
| [graham-campbell/result-type](https://packagist.org/packages/graham-campbell/result-type) | v1.2.0 | MIT |
| [guzzlehttp/guzzle](https://packagist.org/packages/guzzlehttp/guzzle) | 7.17.2 | MIT |
| [guzzlehttp/promises](https://packagist.org/packages/guzzlehttp/promises) | 2.6.2 | MIT |
| [guzzlehttp/psr7](https://packagist.org/packages/guzzlehttp/psr7) | 2.13.7 | MIT |
| [guzzlehttp/uri-template](https://packagist.org/packages/guzzlehttp/uri-template) | v1.0.11 | MIT |
| [laravel/framework](https://packagist.org/packages/laravel/framework) | v12.75.0 | MIT |
| [laravel/prompts](https://packagist.org/packages/laravel/prompts) | v0.3.28 | MIT |
| [laravel/serializable-closure](https://packagist.org/packages/laravel/serializable-closure) | v2.2.0 | MIT |
| [laravel/tinker](https://packagist.org/packages/laravel/tinker) | v2.11.1 | MIT |
| [league/commonmark](https://packagist.org/packages/league/commonmark) | 2.10.11 | BSD-3-Clause |
| [league/config](https://packagist.org/packages/league/config) | v1.2.0 | BSD-3-Clause |
| [league/flysystem](https://packagist.org/packages/league/flysystem) | 3.36.0 | MIT |
| [league/flysystem-local](https://packagist.org/packages/league/flysystem-local) | 3.35.3 | MIT |
| [league/mime-type-detection](https://packagist.org/packages/league/mime-type-detection) | 1.17.0 | MIT |
| [league/uri](https://packagist.org/packages/league/uri) | 7.10.1 | MIT |
| [league/uri-interfaces](https://packagist.org/packages/league/uri-interfaces) | 7.10.1 | MIT |
| [monolog/monolog](https://packagist.org/packages/monolog/monolog) | 3.13.0 | MIT |
| [nesbot/carbon](https://packagist.org/packages/nesbot/carbon) | 3.15.2 | MIT |
| [nette/schema](https://packagist.org/packages/nette/schema) | v1.4.0 | BSD-3-Clause, GPL-2.0-only, GPL-3.0-only |
| [nette/utils](https://packagist.org/packages/nette/utils) | v4.1.6 | BSD-3-Clause, GPL-2.0-only, GPL-3.0-only |
| [nikic/php-parser](https://packagist.org/packages/nikic/php-parser) | v5.10.0 | BSD-3-Clause |
| [nunomaduro/termwind](https://packagist.org/packages/nunomaduro/termwind) | v2.4.1 | MIT |
| [openspout/openspout](https://packagist.org/packages/openspout/openspout) | v4.28.5 | MIT |
| [phpoption/phpoption](https://packagist.org/packages/phpoption/phpoption) | 1.10.0 | Apache-2.0 |
| [psr/clock](https://packagist.org/packages/psr/clock) | 1.0.0 | MIT |
| [psr/container](https://packagist.org/packages/psr/container) | 2.0.2 | MIT |
| [psr/event-dispatcher](https://packagist.org/packages/psr/event-dispatcher) | 1.0.0 | MIT |
| [psr/http-client](https://packagist.org/packages/psr/http-client) | 1.0.3 | MIT |
| [psr/http-factory](https://packagist.org/packages/psr/http-factory) | 1.1.0 | MIT |
| [psr/http-message](https://packagist.org/packages/psr/http-message) | 2.0 | MIT |
| [psr/log](https://packagist.org/packages/psr/log) | 3.0.2 | MIT |
| [psr/simple-cache](https://packagist.org/packages/psr/simple-cache) | 3.0.0 | MIT |
| [psy/psysh](https://packagist.org/packages/psy/psysh) | v0.12.24 | MIT |
| [ralouphie/getallheaders](https://packagist.org/packages/ralouphie/getallheaders) | 3.0.3 | MIT |
| [ramsey/collection](https://packagist.org/packages/ramsey/collection) | 2.1.1 | MIT |
| [ramsey/uuid](https://packagist.org/packages/ramsey/uuid) | 4.10.0 | MIT |
| [symfony/clock](https://packagist.org/packages/symfony/clock) | v7.4.21 | MIT |
| [symfony/console](https://packagist.org/packages/symfony/console) | v7.4.24 | MIT |
| [symfony/css-selector](https://packagist.org/packages/symfony/css-selector) | v7.4.22 | MIT |
| [symfony/deprecation-contracts](https://packagist.org/packages/symfony/deprecation-contracts) | v3.8.1 | MIT |
| [symfony/error-handler](https://packagist.org/packages/symfony/error-handler) | v7.4.22 | MIT |
| [symfony/event-dispatcher](https://packagist.org/packages/symfony/event-dispatcher) | v7.4.17 | MIT |
| [symfony/event-dispatcher-contracts](https://packagist.org/packages/symfony/event-dispatcher-contracts) | v3.8.1 | MIT |
| [symfony/finder](https://packagist.org/packages/symfony/finder) | v7.4.25 | MIT |
| [symfony/http-foundation](https://packagist.org/packages/symfony/http-foundation) | v7.4.25 | MIT |
| [symfony/http-kernel](https://packagist.org/packages/symfony/http-kernel) | v7.4.25 | MIT |
| [symfony/mailer](https://packagist.org/packages/symfony/mailer) | v7.4.24 | MIT |
| [symfony/mime](https://packagist.org/packages/symfony/mime) | v7.4.24 | MIT |
| [symfony/polyfill-ctype](https://packagist.org/packages/symfony/polyfill-ctype) | v1.37.0 | MIT |
| [symfony/polyfill-intl-grapheme](https://packagist.org/packages/symfony/polyfill-intl-grapheme) | v1.44.1 | MIT |
| [symfony/polyfill-intl-idn](https://packagist.org/packages/symfony/polyfill-intl-idn) | v1.43.0 | MIT |
| [symfony/polyfill-intl-normalizer](https://packagist.org/packages/symfony/polyfill-intl-normalizer) | v1.43.0 | MIT |
| [symfony/polyfill-mbstring](https://packagist.org/packages/symfony/polyfill-mbstring) | v1.44.1 | MIT |
| [symfony/polyfill-php80](https://packagist.org/packages/symfony/polyfill-php80) | v1.43.0 | MIT |
| [symfony/polyfill-php83](https://packagist.org/packages/symfony/polyfill-php83) | v1.44.1 | MIT |
| [symfony/polyfill-php84](https://packagist.org/packages/symfony/polyfill-php84) | v1.43.0 | MIT |
| [symfony/polyfill-php85](https://packagist.org/packages/symfony/polyfill-php85) | v1.44.0 | MIT |
| [symfony/polyfill-time](https://packagist.org/packages/symfony/polyfill-time) | v1.42.0 | MIT |
| [symfony/polyfill-uuid](https://packagist.org/packages/symfony/polyfill-uuid) | v1.43.0 | MIT |
| [symfony/process](https://packagist.org/packages/symfony/process) | v7.4.24 | MIT |
| [symfony/routing](https://packagist.org/packages/symfony/routing) | v7.4.24 | MIT |
| [symfony/service-contracts](https://packagist.org/packages/symfony/service-contracts) | v3.8.1 | MIT |
| [symfony/string](https://packagist.org/packages/symfony/string) | v7.4.25 | MIT |
| [symfony/translation](https://packagist.org/packages/symfony/translation) | v7.4.24 | MIT |
| [symfony/translation-contracts](https://packagist.org/packages/symfony/translation-contracts) | v3.8.1 | MIT |
| [symfony/uid](https://packagist.org/packages/symfony/uid) | v7.4.21 | MIT |
| [symfony/var-dumper](https://packagist.org/packages/symfony/var-dumper) | v7.4.24 | MIT |
| [tijsverkoyen/css-to-inline-styles](https://packagist.org/packages/tijsverkoyen/css-to-inline-styles) | v2.4.0 | BSD-3-Clause |
| [vlucas/phpdotenv](https://packagist.org/packages/vlucas/phpdotenv) | v5.8.1 | BSD-3-Clause |
| [voku/portable-ascii](https://packagist.org/packages/voku/portable-ascii) | 2.1.1 | MIT |

#### Phát triển và kiểm thử

| Gói và nguồn | Phiên bản | Giấy phép |
|---|---|---|
| [fakerphp/faker](https://packagist.org/packages/fakerphp/faker) | v1.24.1 | MIT |
| [filp/whoops](https://packagist.org/packages/filp/whoops) | 2.19.4 | MIT |
| [hamcrest/hamcrest-php](https://packagist.org/packages/hamcrest/hamcrest-php) | v3.0.0 | BSD-3-Clause |
| [laravel/pail](https://packagist.org/packages/laravel/pail) | v1.3.0 | MIT |
| [laravel/pint](https://packagist.org/packages/laravel/pint) | v1.30.4 | MIT |
| [laravel/sail](https://packagist.org/packages/laravel/sail) | v1.71.0 | MIT |
| [mockery/mockery](https://packagist.org/packages/mockery/mockery) | 1.6.15 | BSD-3-Clause |
| [myclabs/deep-copy](https://packagist.org/packages/myclabs/deep-copy) | 1.14.0 | MIT |
| [nunomaduro/collision](https://packagist.org/packages/nunomaduro/collision) | v8.9.6 | MIT |
| [phar-io/manifest](https://packagist.org/packages/phar-io/manifest) | 2.0.4 | BSD-3-Clause |
| [phar-io/version](https://packagist.org/packages/phar-io/version) | 3.2.1 | BSD-3-Clause |
| [phpunit/php-code-coverage](https://packagist.org/packages/phpunit/php-code-coverage) | 11.0.12 | BSD-3-Clause |
| [phpunit/php-file-iterator](https://packagist.org/packages/phpunit/php-file-iterator) | 5.1.1 | BSD-3-Clause |
| [phpunit/php-invoker](https://packagist.org/packages/phpunit/php-invoker) | 5.0.1 | BSD-3-Clause |
| [phpunit/php-text-template](https://packagist.org/packages/phpunit/php-text-template) | 4.0.1 | BSD-3-Clause |
| [phpunit/php-timer](https://packagist.org/packages/phpunit/php-timer) | 7.0.1 | BSD-3-Clause |
| [phpunit/phpunit](https://packagist.org/packages/phpunit/phpunit) | 11.5.58 | BSD-3-Clause |
| [sebastian/cli-parser](https://packagist.org/packages/sebastian/cli-parser) | 3.0.2 | BSD-3-Clause |
| [sebastian/code-unit](https://packagist.org/packages/sebastian/code-unit) | 3.0.3 | BSD-3-Clause |
| [sebastian/code-unit-reverse-lookup](https://packagist.org/packages/sebastian/code-unit-reverse-lookup) | 4.0.1 | BSD-3-Clause |
| [sebastian/comparator](https://packagist.org/packages/sebastian/comparator) | 6.3.3 | BSD-3-Clause |
| [sebastian/complexity](https://packagist.org/packages/sebastian/complexity) | 4.0.1 | BSD-3-Clause |
| [sebastian/diff](https://packagist.org/packages/sebastian/diff) | 6.0.2 | BSD-3-Clause |
| [sebastian/environment](https://packagist.org/packages/sebastian/environment) | 7.2.1 | BSD-3-Clause |
| [sebastian/exporter](https://packagist.org/packages/sebastian/exporter) | 6.3.2 | BSD-3-Clause |
| [sebastian/global-state](https://packagist.org/packages/sebastian/global-state) | 7.0.2 | BSD-3-Clause |
| [sebastian/lines-of-code](https://packagist.org/packages/sebastian/lines-of-code) | 3.0.1 | BSD-3-Clause |
| [sebastian/object-enumerator](https://packagist.org/packages/sebastian/object-enumerator) | 6.0.1 | BSD-3-Clause |
| [sebastian/object-reflector](https://packagist.org/packages/sebastian/object-reflector) | 4.0.1 | BSD-3-Clause |
| [sebastian/recursion-context](https://packagist.org/packages/sebastian/recursion-context) | 6.0.3 | BSD-3-Clause |
| [sebastian/type](https://packagist.org/packages/sebastian/type) | 5.1.3 | BSD-3-Clause |
| [sebastian/version](https://packagist.org/packages/sebastian/version) | 5.0.2 | BSD-3-Clause |
| [staabm/side-effects-detector](https://packagist.org/packages/staabm/side-effects-detector) | 1.0.5 | MIT |
| [symfony/yaml](https://packagist.org/packages/symfony/yaml) | v7.4.25 | MIT |
| [theseer/tokenizer](https://packagist.org/packages/theseer/tokenizer) | 1.3.1 | BSD-3-Clause |

## 4. Tài nguyên giao diện và 3D

| Thành phần | Nguồn và cách sử dụng | Giấy phép |
|---|---|---|
| [Be Vietnam Pro](https://fonts.google.com/specimen/Be+Vietnam+Pro) | Google Fonts, độ đậm 400–800, không cố định phiên bản | [OFL-1.1](https://github.com/google/fonts/blob/main/ofl/bevietnampro/OFL.txt) |
| [Oak Veneer 01](https://polyhaven.com/a/oak_veneer_01), Jenelle van Heerden | Vân gỗ cho sàn và tủ | [CC0](https://polyhaven.com/license) |
| [Marble 01](https://polyhaven.com/a/marble_01) và [Fabric Pattern 07](https://polyhaven.com/a/fabric_pattern_07), Rob Tuytel | Đá lát sàn và vải | [CC0](https://polyhaven.com/license) |

Nhóm tổng hợp [ảnh sản phẩm, ảnh danh mục, banner và biểu tượng giỏ hàng](../app-php/public/images/) cùng [biểu tượng trang web](../app-php/public/favicon.svg) từ nhiều nguồn. Hiện chưa xác định được nguồn gốc và giấy phép của từng tệp.
