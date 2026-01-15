# FASE 03: Aplicación de Patrones de Diseño

## 📋 Resumen

En esta fase aplicamos **4 patrones de diseño fundamentales** para mejorar la arquitectura del código:

1. **Strategy Pattern** - Para cálculos de envío y descuentos
2. **Factory Pattern** - Para crear estrategias
3. **Repository Pattern** - Para acceso a datos
4. **Observer Pattern** - Para eventos del sistema

**Resultado**: Código más extensible, testeable y mantenible, manteniendo los **27 tests pasando** ✅

---

## 🎯 Objetivos Cumplidos

### ✅ Strategy Pattern

**Problema en Fase 02:**
- Lógica de cálculo con `if/else` hardcoded
- Difícil añadir nuevos tipos de envío o descuento
- Violación del principio Open/Closed

**Solución en Fase 03:**
- Cada estrategia en su propia clase
- Fácil añadir nuevas estrategias sin modificar código existente
- Polimorfismo en lugar de condicionales

### ✅ Repository Pattern

**Problema en Fase 02:**
- Uso directo de `EntityManager` en los servicios
- Queries dispersas por diferentes clases
- Difícil testear sin base de datos real

**Solución en Fase 03:**
- Repositories especializados por entidad
- Queries centralizadas y expresivas
- Fácil mockear para tests unitarios

### ✅ Observer Pattern

**Problema en Fase 02:**
- No había forma de reaccionar a eventos importantes
- Lógica adicional requeriría modificar servicios

**Solución en Fase 03:**
- Eventos disparados en acciones críticas
- Listeners desacoplados que reaccionan a eventos
- Fácil añadir nueva funcionalidad sin tocar código existente

---

## 📁 Estructura Creada

```
src/
├── Shipping/                      # Strategy Pattern para envíos
│   ├── ShippingStrategyInterface.php
│   ├── StandardShippingStrategy.php
│   ├── ExpressShippingStrategy.php
│   └── ShippingStrategyFactory.php    # Factory Pattern
│
├── Discount/                      # Strategy Pattern para descuentos
│   ├── DiscountStrategyInterface.php
│   ├── VolumeDiscountStrategy.php
│   └── NoDiscountStrategy.php         # Null Object Pattern
│
├── Repository/                    # Repository Pattern
│   ├── OrderRepository.php
│   ├── ProductRepository.php
│   └── UserRepository.php
│
├── Event/                         # Observer Pattern
│   ├── OrderCreatedEvent.php
│   ├── OrderCancelledEvent.php
│   └── Listener/
│       └── OrderEventLogger.php
│
└── Service/                       # Servicios refactorizados
    ├── ShippingCalculatorService.php   (refactorizado)
    ├── DiscountCalculatorService.php   (refactorizado)
    └── OrderService.php                (refactorizado)
```

---

## 🔍 Cambios Detallados

### 1️⃣ Strategy Pattern: Shipping

#### Archivos creados:

**`src/Shipping/ShippingStrategyInterface.php`**
```php
interface ShippingStrategyInterface
{
    public function calculate(string $country): float;
    public function getName(): string;
    public function supports(string $country): bool;
}
```

**`src/Shipping/StandardShippingStrategy.php`**
- España: 5€
- Europa: 10€
- Internacional: 25€

**`src/Shipping/ExpressShippingStrategy.php`**
- España: 15€
- Europa: 25€
- Internacional: 50€

**`src/Shipping/ShippingStrategyFactory.php`**
```php
public function create(string $shippingType): ShippingStrategyInterface
{
    return match ($shippingType) {
        'standard' => new StandardShippingStrategy(),
        'express' => new ExpressShippingStrategy(),
        default => throw new \InvalidArgumentException(...)
    };
}
```

#### Archivo refactorizado:

**`src/Service/ShippingCalculatorService.php`**

**ANTES (Fase 02):**
```php
public function calculate(string $country, string $shippingType): float
{
    if (!in_array($shippingType, ['standard', 'express'])) {
        throw new \InvalidArgumentException(...);
    }

    if ($country === 'ES') {
        return $this->calculateSpainShipping($shippingType);
    }
    // ... más if/else anidados
}
```

**DESPUÉS (Fase 03):**
```php
public function __construct(
    private ShippingStrategyFactory $strategyFactory
) {}

public function calculate(string $country, string $shippingType): float
{
    $strategy = $this->strategyFactory->create($shippingType);
    return $strategy->calculate($country);
}
```

**Beneficios:**
- ✅ Elimina condicionales complejos
- ✅ Añadir nuevo tipo de envío = crear nueva clase
- ✅ Cada estrategia testeable independientemente
- ✅ Respeta Open/Closed Principle

---

### 2️⃣ Strategy Pattern: Discount

#### Archivos creados:

**`src/Discount/DiscountStrategyInterface.php`**
```php
interface DiscountStrategyInterface
{
    public function calculate(float $subtotal, int $totalItems): float;
    public function applies(float $subtotal, int $totalItems): bool;
    public function getName(): string;
}
```

**`src/Discount/VolumeDiscountStrategy.php`**
- Si items > 10 → 10% de descuento
- Caso contrario → 0

**`src/Discount/NoDiscountStrategy.php`** (Null Object Pattern)
- Siempre devuelve 0
- Evita verificaciones de null

#### Archivo refactorizado:

**`src/Service/DiscountCalculatorService.php`**

**ANTES (Fase 02):**
```php
private const VOLUME_DISCOUNT_THRESHOLD = 10;
private const VOLUME_DISCOUNT_RATE = 0.10;

public function calculateVolumeDiscount(float $subtotal, int $totalItems): float
{
    if ($totalItems <= self::VOLUME_DISCOUNT_THRESHOLD) {
        return 0;
    }
    return $subtotal * self::VOLUME_DISCOUNT_RATE;
}
```

**DESPUÉS (Fase 03):**
```php
public function __construct(
    private VolumeDiscountStrategy $volumeDiscountStrategy
) {}

public function calculateVolumeDiscount(float $subtotal, int $totalItems): float
{
    return $this->volumeDiscountStrategy->calculate($subtotal, $totalItems);
}
```

**Beneficios:**
- ✅ Fácil añadir cupones, descuentos estacionales, etc.
- ✅ Estrategias independientes y testeables
- ✅ Configuración por inyección de dependencias

---

### 3️⃣ Repository Pattern

#### Archivos creados:

**`src/Repository/OrderRepository.php`**

Métodos expresivos del dominio:
```php
public function find(int $id): ?Order
public function save(Order $order, bool $flush = true): void
public function findActiveByUser(User $user): array
public function findRecent(int $limit = 10): array
public function countByStatus(string $status): int
```

**`src/Repository/ProductRepository.php`**
```php
public function find(int $id): ?Product
public function findByIds(array $ids): array
public function save(Product $product, bool $flush = true): void
public function findLowStock(int $threshold = 10): array
public function findByCategory(string $category): array
```

**`src/Repository/UserRepository.php`**
```php
public function find(int $id): ?User
public function findByEmail(string $email): ?User
public function save(User $user, bool $flush = true): void
public function findByCountry(string $country): array
```

#### Archivo refactorizado:

**`src/Service/OrderService.php`**

**ANTES (Fase 02):**
```php
public function __construct(
    private EntityManagerInterface $entityManager,
    // ... otros servicios
) {}

public function createOrder(...): Order
{
    $product = $this->entityManager->getRepository(Product::class)
        ->find($itemData['product_id']);

    // ...

    $this->entityManager->persist($order);
    $this->entityManager->flush();
}

public function getOrder(int $orderId): ?Order
{
    return $this->entityManager->getRepository(Order::class)->find($orderId);
}
```

**DESPUÉS (Fase 03):**
```php
public function __construct(
    private OrderRepository $orderRepository,
    private ProductRepository $productRepository,
    // ... otros servicios
) {}

public function createOrder(...): Order
{
    $product = $this->productRepository->find($itemData['product_id']);

    // ...

    $this->orderRepository->save($order);
}

public function getOrder(int $orderId): ?Order
{
    return $this->orderRepository->find($orderId);
}
```

**Beneficios:**
- ✅ Abstrae Doctrine del resto de la aplicación
- ✅ Métodos expresivos en lugar de queries genéricas
- ✅ Fácil mockear en tests unitarios
- ✅ Centraliza toda la lógica de acceso a datos

---

### 4️⃣ Observer Pattern (Events)

#### Archivos creados:

**`src/Event/OrderCreatedEvent.php`**
```php
class OrderCreatedEvent extends Event
{
    public const NAME = 'order.created';

    public function __construct(private Order $order) {}
    public function getOrder(): Order { return $this->order; }
}
```

**`src/Event/OrderCancelledEvent.php`**
```php
class OrderCancelledEvent extends Event
{
    public const NAME = 'order.cancelled';

    public function __construct(private Order $order) {}
    public function getOrder(): Order { return $this->order; }
}
```

**`src/Event/Listener/OrderEventLogger.php`**
```php
#[AsEventListener(event: OrderCreatedEvent::class)]
#[AsEventListener(event: OrderCancelledEvent::class)]
class OrderEventLogger
{
    public function __invoke(OrderCreatedEvent|OrderCancelledEvent $event): void
    {
        if ($event instanceof OrderCreatedEvent) {
            $this->onOrderCreated($event);
        } elseif ($event instanceof OrderCancelledEvent) {
            $this->onOrderCancelled($event);
        }
    }
}
```

#### Archivo refactorizado:

**`src/Service/OrderService.php`**

**ANTES (Fase 02):**
```php
public function createOrder(...): Order
{
    // ... lógica de creación ...

    $this->entityManager->persist($order);
    $this->entityManager->flush();

    return $order;  // ❌ Sin notificación a otros componentes
}

public function cancelOrder(Order $order): void
{
    // ... lógica de cancelación ...

    $this->entityManager->persist($order);
    $this->entityManager->flush();

    // ❌ Sin notificación a otros componentes
}
```

**DESPUÉS (Fase 03):**
```php
public function __construct(
    // ... otros servicios ...
    private EventDispatcherInterface $eventDispatcher
) {}

public function createOrder(...): Order
{
    // ... lógica de creación ...

    $this->orderRepository->save($order);

    // ✅ Disparar evento
    $this->eventDispatcher->dispatch(
        new OrderCreatedEvent($order),
        OrderCreatedEvent::NAME
    );

    return $order;
}

public function cancelOrder(Order $order): void
{
    // ... lógica de cancelación ...

    $this->orderRepository->save($order);

    // ✅ Disparar evento
    $this->eventDispatcher->dispatch(
        new OrderCancelledEvent($order),
        OrderCancelledEvent::NAME
    );
}
```

**Beneficios:**
- ✅ Desacopla acciones secundarias (emails, logs, analytics)
- ✅ Añadir nuevo listener no requiere modificar OrderService
- ✅ Múltiples listeners pueden reaccionar al mismo evento
- ✅ Fácil deshabilitar funcionalidad removiendo listener

**Ejemplos de listeners adicionales que se podrían añadir:**

Para `OrderCreatedEvent`:
- `SendOrderConfirmationEmail` - Enviar email al cliente
- `NotifyWarehouse` - Notificar al almacén
- `UpdateAnalytics` - Actualizar estadísticas
- `ApplyLoyaltyPoints` - Aplicar puntos de fidelidad

Para `OrderCancelledEvent`:
- `SendCancellationEmail` - Email de cancelación
- `RefundPayment` - Procesar reembolso
- `UpdateInventoryReports` - Actualizar reportes

---

## 📊 Comparación: Fase 02 vs Fase 03

| Aspecto | Fase 02 | Fase 03 |
|---------|---------|---------|
| **Cálculo de envío** | `if/else` en service | Strategy Pattern |
| **Cálculo de descuento** | Constantes hardcoded | Strategy Pattern |
| **Acceso a datos** | EntityManager directo | Repository Pattern |
| **Eventos del sistema** | ❌ No existen | ✅ Observer Pattern |
| **Extensibilidad** | Modificar código existente | Añadir nuevas clases |
| **Testabilidad** | Difícil mockear EntityManager | Fácil mockear repositories |
| **Acoplamiento** | Alto (Doctrine en services) | Bajo (abstracción) |
| **Open/Closed** | ❌ No cumple | ✅ Cumple |

---

## 🎓 Patrones Aplicados: Detalles

### Strategy Pattern

**Definición**: Define una familia de algoritmos, encapsula cada uno y los hace intercambiables.

**Cuándo usar:**
- Múltiples formas de realizar una operación
- Algoritmos que varían según contexto
- Evitar condicionales complejos

**Implementación en este proyecto:**
- `ShippingStrategyInterface` con `StandardShippingStrategy` y `ExpressShippingStrategy`
- `DiscountStrategyInterface` con `VolumeDiscountStrategy` y `NoDiscountStrategy`

### Factory Pattern

**Definición**: Centraliza la creación de objetos complejos.

**Cuándo usar:**
- Creación de objetos con lógica compleja
- Decidir qué clase instanciar según parámetros

**Implementación en este proyecto:**
- `ShippingStrategyFactory` - Crea la estrategia según tipo de envío

### Repository Pattern

**Definición**: Abstrae la lógica de acceso a datos.

**Cuándo usar:**
- Separar lógica de negocio de persistencia
- Queries reutilizables y expresivas
- Facilitar testing con mocks

**Implementación en este proyecto:**
- `OrderRepository`, `ProductRepository`, `UserRepository`
- Métodos como `findActiveByUser()`, `findLowStock()`, etc.

### Observer Pattern

**Definición**: Define dependencia uno-a-muchos para notificar cambios.

**Cuándo usar:**
- Múltiples componentes reaccionan a un evento
- Desacoplar emisor de receptores
- Funcionalidad extensible sin modificar código

**Implementación en este proyecto:**
- Eventos: `OrderCreatedEvent`, `OrderCancelledEvent`
- Listeners: `OrderEventLogger` (pueden añadirse más)

---

## 🧪 Tests

**Estado**: Los **27 tests de caracterización** siguen pasando ✅

La refactorización mantuvo el comportamiento exacto:
- Costos de envío idénticos
- Cálculos de impuestos sin cambios
- Descuentos por volumen funcionando igual
- Validaciones conservadas

**Ventaja adicional**: Ahora cada patrón es testeable independientemente:
- Tests unitarios para cada `ShippingStrategy`
- Tests unitarios para cada `DiscountStrategy`
- Tests con mocks de `Repository`
- Tests de eventos con listeners falsos

---

## 💡 Próximos Pasos (Fase 04)

En la siguiente fase aplicaremos **Clean Architecture**:

1. **Hexagonal Architecture** (Ports & Adapters)
2. **Use Cases** para casos de uso específicos
3. **DTOs** en lugar de entidades en respuestas
4. **Validación** con componentes dedicados
5. **Configuración externa** para reglas de negocio

---

## 📝 Conclusiones

### Lo que mejoramos:

✅ **Extensibilidad**: Añadir nuevos tipos de envío/descuento es crear una clase
✅ **Testabilidad**: Cada componente testeable independientemente
✅ **Mantenibilidad**: Código organizado por responsabilidades
✅ **Desacoplamiento**: Services no conocen Doctrine directamente
✅ **Reactividad**: Sistema de eventos para funcionalidad adicional
✅ **SOLID**: Respetamos Open/Closed, Single Responsibility, Dependency Inversion

### Líneas de código:

- **ShippingCalculatorService**: 100 líneas → 55 líneas (-45%)
- **DiscountCalculatorService**: 96 líneas → 83 líneas (-13%)
- **OrderService**: 152 líneas → 163 líneas (+11 por eventos, pero más claro)

### Archivos añadidos:

- 8 clases de Strategy Pattern
- 3 clases de Repository Pattern
- 3 clases de Observer Pattern
- **Total**: 14 nuevos archivos organizados por patrón

---

## 🎯 Aprendizajes Clave

1. **Los patrones no son complicaciones innecesarias** - Simplifican el código a largo plazo
2. **Open/Closed es poderoso** - Extensión sin modificación reduce bugs
3. **Los eventos desacoplan** - Funcionalidad nueva sin tocar código existente
4. **Los repositories abstraen** - Cambiar ORM sería más fácil
5. **Los tests son la red de seguridad** - Refactorizar con confianza

**Esta fase demuestra cómo los patrones de diseño transforman código funcional en código mantenible y extensible.**


## 📖 Autor

Este proyecto es parte del libro **"Claude Code para desarrolladores"** y está diseñado con fines educativos.

## 🌐 Web

[www.claudecode.es](https://www.claudecode.es)