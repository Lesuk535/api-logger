# Symfony → модульний моноліт: налаштування з нуля

Покрокова інструкція, як підготувати **новий** Symfony-проєкт під модульну архітектуру
(modular monolith з light-DDD): один застосунок і деплой, але код розбитий на модулі
з чіткими межами, які примусово дотримуються.

> **Про команди.** Нижче `composer ...` / `bin/console ...` — виконуй у своєму середовищі.
> Якщо проєкт у Docker, додавай свій раннер, напр. `docker compose run --rm php composer ...`.

---

## 0. Ідея

- **Модуль** = одна бізнес-можливість (Catalog, Billing, Logging…) = один bounded context.
- Усередині модуля — **шари DDD**: `Domain → Application ← Infrastructure`, плюс `Presentation` і `Contract`.
- Модулі спілкуються **тільки через `Contract/`** — більше нічого назовні не видно.
- Межі стереже **Deptrac** (статичний аналіз), бо контейнер Symfony сам ізоляції не дає.

---

## 1. Створити проєкт

```bash
composer create-project symfony/skeleton my-app
cd my-app
```

PSR-4 у `composer.json` уже мапить `App\` → `src/`. Тобто будь-який клас у
`src/Modules/Catalog/...` автоматично стає `App\Modules\Catalog\...` — **нічого
в автозавантаженні налаштовувати не треба**.

---

## 2. Структура одного модуля

Домовляємось про розкладку (приклад — модуль `Catalog`):

```text
src/Modules/Catalog/
├── Domain/                 # чистий PHP, без фреймворку/Doctrine
│   ├── Entity/              #   агрегати (створюються через фабрику, тримають інваріанти)
│   ├── ValueObject/         #   типізовані значення з інваріантами
│   └── Repository/          #   ПОРТИ (інтерфейси) write-сторони
├── Application/            # use-case'и / оркестрація (без I/O)
│   ├── Command/             #   запис: <Name>Handler з __invoke(...параметри)
│   ├── Query/               #   читання: <Name>Handler + read-порт
│   └── *FacadeHandler.php   #   реалізації Contract-фасадів (чиста оркестрація)
├── Infrastructure/        # адаптери до зовнішнього світу + framework glue
│   ├── Persistence/
│   │   ├── Doctrine/        #   реалізації портів (БД)
│   │   └── Migrations/      #   міграції САМЕ цього модуля
│   └── Symfony/             #   composition root: services.yaml + routes.yaml
├── Presentation/          # точки входу: HTTP-контролери, message-handler'и
├── Contract/              # ЄДИНА публічна поверхня для інших модулів
│   ├── *Facade.php          #   write-фасад (sync)
│   ├── *Finder.php          #   read-фасад (sync, окремо — CQRS на межі)
│   ├── DTO/                 #   вхідні/вихідні DTO (примітиви)
│   └── Event/               #   публічні події (async)
└── Tests/                 # тести модуля: Unit/, Integration/, Functional/, Support/ (фейки)
```

Правило напряму залежностей:

```text
Presentation ─┐
              ├─→ Application ─→ Domain ←─ Infrastructure
Contract  ────┘
```

`Domain` не залежить ні від чого. Усі стрілки вказують усередину — звідси тестованість
без БД і фреймворку.

---

## 3. Реєстрація сервісів (per-module, авто-discovery)

Звужуємо глобальний resource-loader і даємо кожному модулю свій `services.yaml`.

`config/services.yaml`:

```yaml
# Кожен модуль приносить свій services.yaml — glob підхоплює нові модулі сам.
imports:
    - { resource: '../src/Modules/*/Infrastructure/Symfony/services.yaml' }

services:
    _defaults:
        autowire: true
        autoconfigure: true

    App\:
        resource: '../src/'
        exclude:
            - '../src/Kernel.php'
            # Не сервіси: домен-моделі, VO, DTO, події, класи міграцій.
            - '../src/Modules/*/Domain/Entity/'
            - '../src/Modules/*/Domain/ValueObject/'
            - '../src/Modules/*/Contract/DTO/'
            - '../src/Modules/*/Contract/Event/'
            - '../src/Modules/*/Infrastructure/Persistence/Migrations/'
```

`src/Modules/Catalog/Infrastructure/Symfony/services.yaml` — лише явні прив'язки портів:

```yaml
services:
    _defaults:
        autowire: true
        autoconfigure: true

    # Порт (Domain) → адаптер (Infrastructure).
    App\Modules\Catalog\Domain\Repository\ProductRepositoryInterface:
        '@App\Modules\Catalog\Infrastructure\Persistence\Doctrine\ProductRepository'

    # Публічний фасад (Contract) → реалізація (Application).
    App\Modules\Catalog\Contract\CatalogFacade:
        '@App\Modules\Catalog\Application\CatalogFacadeHandler'
```

> Решта класів реєструється автоматично глобальним `App\: resource`. Команди/console/
> handler'и підхоплюються через `autoconfigure` (`#[AsMessageHandler]`, `#[AsCommand]` тощо)
> — жодних «service provider'ів», як у Laravel, не потрібно.

---

## 4. Роутинг (per-module, авто-discovery)

`config/routes.yaml`:

```yaml
controllers:
    resource: routing.controllers   # дефолт зі скелета

# Маршрути кожного модуля — glob підхоплює нові модулі сам.
modules:
    resource: '../src/Modules/*/Infrastructure/Symfony/routes.yaml'
```

`src/Modules/Catalog/Infrastructure/Symfony/routes.yaml`:

```yaml
catalog:
    resource: '../../Presentation/Controller/'   # відносно цього файлу
    type: attribute
    prefix: /api/catalog       # префікс URL
    name_prefix: catalog_      # префікс імені роуту → колізії імен неможливі
```

Контролери позначаєш атрибутами `#[Route('/products', name: 'list', methods: ['GET'])]`
— з `name_prefix` ім'я стане `catalog_list`. Перевірка: `bin/console debug:router`.

> **У api-logger публічне HTTP — ресурси API Platform** (формат JSON:API), а не контролери:
> `<Module>/Presentation/Api/Resource/*` + provider/processor над handler'ами модуля. Бандл сам
> додає ці теки в `api_platform.mapping.paths`, тож `routes.yaml` модулю не потрібен. Звичайний
> контролер із `routes.yaml`, як вище, — лише для нестандартних ендпоінтів (ingest від SDK).
> Деталі — скіл `module-code-conventions`, розділ «HTTP API».

> На відміну від Laravel, роути компілюються в оптимізований matcher на `cache:warmup`,
> кеш надійний (немає проблеми `route:cache` із closure).

---

## 5. Комунікація між модулями

Тільки через `Contract/`. Два стилі:

### Синхронно — фасад (потрібна відповідь зараз)

```php
// Contract: інтерфейс + DTO з примітивів
interface CatalogFacade {
    public function addProduct(AddProductInput $input): string;
}

// Application: реалізація (чиста оркестрація — розкладає публічний DTO в аргументи handler'а)
final class CatalogFacadeHandler implements CatalogFacade { /* ... */ }

// Інший модуль інжектить ТІЛЬКИ інтерфейс:
public function __construct(private CatalogFacade $catalog) {}
```

### Асинхронно — подія (просто «повідомити, що сталось»)

```php
// Contract/Event: сама подія і є контракт (окремий DTO не потрібен)
final readonly class ProductAdded {
    public function __construct(public string $productId) {}
}

// Модуль-джерело лише оголошує факт:
$this->eventBus->dispatch(new ProductAdded($id));

// Будь-який інший модуль підписується у себе:
#[AsMessageHandler]
final class OnProductAdded {
    public function __invoke(ProductAdded $event): void { /* ... */ }
}
```

Для подій постав Messenger:

```bash
composer require symfony/messenger
```

Транспорт обирається лише DSN — код модулів його не бачить
(`config/packages/messenger.yaml`):

```yaml
framework:
    messenger:
        transports:
            async: '%env(MESSENGER_TRANSPORT_DSN)%'
        routing:
            App\Modules\Catalog\Contract\Event\ProductAdded: async
```

```dotenv
# .env — старт: обробка в тому ж процесі
MESSENGER_TRANSPORT_DSN=sync://
# прод/async: MESSENGER_TRANSPORT_DSN=redis://redis:6379/messages
```

**Правило вибору:** потрібен результат зараз → фасад/finder; просто реакція на факт → подія.

---

## 6. CQRS-lite: розділити читання і запис

Усередині `Application/` дві гілки, що **не ділять модель**:

| | Write (Command) | Read (Query) |
|---|---|---|
| Шлях | через агрегат + write-порт (інваріанти) | в обхід домену, через read-порт |
| Модель | Entity | плоский view-DTO |
| Повертає | id / void | `list<View>` |

- **Write-порт** живе в `Domain/Repository/` (зберегти агрегат — доменна потреба).
- **Read-порт** живе в `Application/Query/` (читання — це query-concern, не доменне правило),
  повертає view-DTO напряму (без гідрації агрегатів).
- Для іншого модуля read виставляється окремим **read-фасадом** у Contract (`*Finder`),
  що повертає Contract-`*View` — окремо від write-фасаду.

Handler'и можна викликати напряму (CQRS-lite) або через окремі шини
`command.bus`/`query.bus` — за потреби.

---

## 7. Правило розміщення інтерфейсів і реалізацій

Це — серце чистоти шарів:

- **Інтерфейс (порт)** → там, хто його *потребує*: write-порт у `Domain`, read-порт у `Application`.
- **Реалізація (адаптер)** → за тим, що вона *робить*:
  - торкається БД/черги/файлів/HTTP → **Infrastructure** (напр. `Persistence/Doctrine/ProductRepository` — технологію називає тека, не клас);
  - чиста бізнес-оркестрація → **Application** (напр. реалізація фасаду).

Так `Application` лишається без Doctrine → тестується з in-memory підставкою, а адаптер
сховища можна підмінити, не торкаючись ядра.

---

## 8. Міграції — кожна у своєму модулі

```bash
composer require orm   # Doctrine ORM + DBAL + migrations bundle
```

`config/packages/doctrine_migrations.yaml` — по одному `namespace → шлях` на модуль:

```yaml
doctrine_migrations:
    migrations_paths:
        'App\Modules\Catalog\Infrastructure\Persistence\Migrations': '%kernel.project_dir%/src/Modules/Catalog/Infrastructure/Persistence/Migrations'
        # ...по рядку на кожен модуль
```

ORM-мапінг теж per-module (`config/packages/doctrine.yaml`, `auto_mapping: false`):

```yaml
doctrine:
    orm:
        auto_mapping: false
        mappings:
            Catalog:
                type: attribute
                is_bundle: false
                dir: '%kernel.project_dir%/src/Modules/Catalog/Domain/Entity'
                prefix: 'App\Modules\Catalog\Domain\Entity'
```

> Хочеш тримати `Domain` повністю чистим (без `#[ORM\*]` атрибутів) — використовуй
> XML-мапінг у `Infrastructure/` замість атрибутів на сутностях.

Генерація кладе міграцію в потрібний модуль через `--namespace`; застосування агрегує всі:

```bash
bin/console doctrine:migrations:diff --namespace='App\Modules\Catalog\Infrastructure\Persistence\Migrations'
bin/console doctrine:migrations:migrate
```

> Класи міграцій лежать усередині `src/`, тож не забудь виключити їх із реєстрації
> сервісів (див. `exclude` у кроці 3).

---

## 9. Межі модулів: Deptrac (обов'язково)

Без автоперевірки межі «попливуть» за тиждень.

```bash
composer require --dev deptrac/deptrac
```

`deptrac.yaml` — шари роблять **неперекривними**: «нутрощі» = модуль МІНУС його `Contract/`:

```yaml
deptrac:
    paths:
        - ./src
    layers:
        - name: CatalogInternal
          collectors:
              - type: bool
                must:     [{ type: directory, value: src/Modules/Catalog/.* }]
                must_not: [{ type: directory, value: src/Modules/Catalog/Contract/.* }]
        - name: CatalogContract
          collectors:
              - { type: directory, value: src/Modules/Catalog/Contract/.* }
        # ...пара шарів на кожен модуль (BillingInternal/BillingContract, ...)

    ruleset:
        CatalogInternal:
            - CatalogContract      # власні ворота
            - BillingContract      # + ЛИШЕ ворота інших модулів
        CatalogContract: ~         # ворота самодостатні
```

Сенс: модуль бачить власні нутрощі + **тільки `Contract/` інших модулів**. Спроба
заінжектити чужий `Domain`/`Application` → провал збірки.

Запускай у CI: `vendor/bin/deptrac analyse`.

---

## 10. Якість коду

```bash
composer require --dev phpstan/phpstan phpstan/extension-installer phpstan/phpstan-symfony
composer require --dev laravel/pint
```

`phpstan.dist.neon`:

```yaml
parameters:
    level: 6
    paths: [src]
    symfony:
        containerXmlPath: var/cache/dev/App_KernelDevDebugContainer.xml
```

> Symfony-екстеншен читає контейнер — роби `bin/console cache:warmup` перед `phpstan analyse`.

`pint.json` (пресет Symfony + strict types):

```json
{
    "preset": "symfony",
    "rules": {
        "declare_strict_types": true,
        "global_namespace_import": { "import_classes": true },
        "ordered_imports": { "sort_algorithm": "alpha" }
    }
}
```

Зручні composer-скрипти:

```json
"scripts": {
    "lint": "pint",
    "analyse": "phpstan analyse",
    "deptrac": "deptrac analyse --config-file=deptrac.yaml",
    "check": ["@lint", "@analyse", "@deptrac"]
}
```

---

## 11. Чек-лист (правила, що тримають архітектуру)

| Правило | Чим забезпечується |
|---|---|
| `Domain` не залежить від фреймворку/БД | Deptrac + дисципліна |
| Через межу модуля — лише `Contract/` | Deptrac (заборона на `Domain/Application/Infrastructure`) |
| Реалізація з I/O → Infrastructure; оркестрація → Application | code review |
| Читання й запис розділені (CQRS-lite) | `Application/Command` + `Application/Query` |
| Entity/VO/DTO/Event/Migrations/Tests — не сервіси | `exclude` у `config/services.yaml` |
| Кожен модуль самодостатній (свій services/routes/migrations) | glob-імпорти + `migrations_paths` |
| Імена роутів без колізій | `name_prefix` на модуль |
| Новий модуль не потребує правок глобального конфігу | glob знаходить його сам |

---

## Додаток: підмодулі (коли модуль виріс)

Великий модуль може ділити **власний** домен на підмодулі
(напр. `Catalog/{Brand,Category,Product}` зі спільною `Catalog/Infrastructure`). Це частини
**одного** контексту, тож:

- спілкуються **прямими доменними викликами**, *не* через `Contract/` (та церемонія — для
  перетину меж *модулів*, не внутрішніх);
- тримай **напрям залежностей без циклів** (`Product → Category/Brand`, не навпаки) —
  за бажанням підстрахуй м'якшим Deptrac-ruleset;
- посилайся одне на одного через **id / value object**, а не через чужий персистенс.

`Contract/` лишається єдиними воротами всього модуля назовні — не внутрішнім парканом.
Коли підмодуль доростає до власного життєвого циклу/споживачів/релізу — підвищуй його до
топ-рівневого `src/Modules/<Name>/` зі своїм `Contract/`.

---

## Порядок дій (TL;DR)

1. `composer create-project symfony/skeleton` → проєкт.
2. Домовитись про `src/Modules/<Module>/{Domain,Application,Infrastructure,Presentation,Contract}`.
3. `config/services.yaml`: звузити `App\` + `exclude` + glob-імпорт модульних `services.yaml`.
4. `config/routes.yaml`: glob-імпорт модульних `routes.yaml` (+ `name_prefix`).
5. `composer require symfony/messenger` → події між модулями.
6. `composer require orm` → per-module `migrations_paths` + мапінг.
7. `composer require --dev deptrac/deptrac phpstan/phpstan laravel/pint` → межі + якість.
8. Перший модуль (можна як еталон-шаблон), далі копіювати.
