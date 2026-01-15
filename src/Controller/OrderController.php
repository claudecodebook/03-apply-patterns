<?php

namespace App\Controller;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\User;
use App\Service\OrderService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * FASE 02: Controller REFACTORIZADO con Services
 *
 * ✅ MEJORAS APLICADAS:
 * 1. ✅ Usa OrderService para orquestar lógica de negocio
 * 2. ✅ Controller delgado: solo maneja HTTP (request/response)
 * 3. ✅ Lógica de negocio delegada a Services
 * 4. ✅ Código más limpio y mantenible
 * 5. ✅ Testeable: Se puede testear OrderService de forma aislada
 *
 * ANTES: ~430 líneas de código legacy
 * DESPUÉS: ~200 líneas de código limpio
 *
 * NOTA: Los 27 tests de la Fase 01 siguen pasando sin cambios
 */
#[Route('/api/orders')]
class OrderController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private OrderService $orderService
    ) {
    }

    /**
     * Crea un nuevo pedido
     *
     * ✅ MEJORADO: Ahora solo maneja HTTP, OrderService hace el trabajo pesado
     */
    #[Route('', name: 'create_order', methods: ['POST'])]
    public function createOrder(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        // Validación básica de inputs
        if (!isset($data['user_id'])) {
            return new JsonResponse(['error' => 'user_id is required'], Response::HTTP_BAD_REQUEST);
        }

        if (!isset($data['items']) || !is_array($data['items']) || empty($data['items'])) {
            return new JsonResponse(['error' => 'items array is required'], Response::HTTP_BAD_REQUEST);
        }

        if (!isset($data['shipping_type'])) {
            return new JsonResponse(['error' => 'shipping_type is required'], Response::HTTP_BAD_REQUEST);
        }

        // Validación de items
        foreach ($data['items'] as $itemData) {
            if (!isset($itemData['product_id']) || !isset($itemData['quantity'])) {
                return new JsonResponse(
                    ['error' => 'Each item must have product_id and quantity'],
                    Response::HTTP_BAD_REQUEST
                );
            }

            if ($itemData['quantity'] <= 0) {
                return new JsonResponse(
                    ['error' => 'Quantity must be greater than 0'],
                    Response::HTTP_BAD_REQUEST
                );
            }
        }

        // Buscar usuario
        $user = $this->entityManager->getRepository(User::class)->find($data['user_id']);
        if (!$user) {
            return new JsonResponse(['error' => 'User not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            // ✅ MEJORADO: Delegar a OrderService
            $order = $this->orderService->createOrder(
                $user,
                $data['items'],
                $data['shipping_type']
            );

            // Formatear respuesta
            return new JsonResponse($this->formatOrderResponse($order), Response::HTTP_CREATED);

        } catch (\RuntimeException $e) {
            // Manejar errores de negocio (stock insuficiente, shipping inválido, etc.)
            if (str_contains($e->getMessage(), 'Insufficient stock')) {
                return new JsonResponse(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
            }

            if (str_contains($e->getMessage(), 'not found')) {
                return new JsonResponse(['error' => $e->getMessage()], Response::HTTP_NOT_FOUND);
            }

            if (str_contains($e->getMessage(), 'Invalid shipping_type')) {
                return new JsonResponse(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
            }

            // Otros errores
            return new JsonResponse(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * Obtiene un pedido por ID
     *
     * ✅ MEJORADO: Método más simple, usa OrderService
     */
    #[Route('/{id}', name: 'get_order', methods: ['GET'])]
    public function getOrder(int $id): JsonResponse
    {
        $order = $this->orderService->getOrder($id);

        if (!$order) {
            return new JsonResponse(['error' => 'Order not found'], Response::HTTP_NOT_FOUND);
        }

        return new JsonResponse($this->formatOrderResponse($order));
    }

    /**
     * Cancela un pedido
     *
     * ✅ MEJORADO: Lógica delegada a OrderService
     */
    #[Route('/{id}/cancel', name: 'cancel_order', methods: ['POST'])]
    public function cancelOrder(int $id): JsonResponse
    {
        $order = $this->orderService->getOrder($id);

        if (!$order) {
            return new JsonResponse(['error' => 'Order not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            // ✅ MEJORADO: Delegar a OrderService
            $this->orderService->cancelOrder($order);

            // Formatear respuesta
            $response = $this->formatOrderResponse($order);
            $response['message'] = 'Order cancelled successfully and stock restored';

            return new JsonResponse($response);

        } catch (\RuntimeException $e) {
            return new JsonResponse(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * ✅ NUEVO: Método privado para formatear respuestas
     * Elimina duplicación de código
     *
     * ANTES: Código de formateo duplicado 3 veces
     * DESPUÉS: Un solo método reutilizable
     */
    private function formatOrderResponse(Order $order): array
    {
        $user = $order->getUser();

        return [
            'id' => $order->getId(),
            'user' => [
                'id' => $user->getId(),
                'name' => $user->getName(),
                'email' => $user->getEmail(),
                'country' => $user->getCountry(),
            ],
            'items' => array_map(function (OrderItem $item) {
                return [
                    'id' => $item->getId(),
                    'product_id' => $item->getProduct()->getId(),
                    'product_name' => $item->getProduct()->getName(),
                    'quantity' => $item->getQuantity(),
                    'price' => $item->getPrice(),
                    'total' => $item->getTotal(),
                ];
            }, $order->getItems()->toArray()),
            'subtotal' => $order->getSubtotal(),
            'tax' => $order->getTax(),
            'shipping' => $order->getShipping(),
            'total' => $order->getTotal(),
            'status' => $order->getStatus(),
            'created_at' => $order->getCreatedAt()->format('Y-m-d H:i:s'),
        ];
    }
}

/**
 * COMPARACIÓN: ANTES vs DESPUÉS
 *
 * ╔═══════════════════════════════════════════════════════════════════════╗
 * ║ MÉTRICA                    │ FASE 00/01 │ FASE 02   │ MEJORA          ║
 * ╠═══════════════════════════════════════════════════════════════════════╣
 * ║ Líneas de código           │ ~430       │ ~200      │ -53%            ║
 * ║ Responsabilidades          │ 10+        │ 1         │ SRP cumplido    ║
 * ║ Complejidad ciclomática    │ Alta       │ Baja      │ ↓↓↓             ║
 * ║ Testabilidad               │ Baja       │ Alta      │ ↑↑↑             ║
 * ║ Mantenibilidad             │ Baja       │ Alta      │ ↑↑↑             ║
 * ║ Código duplicado           │ 3x         │ 0x        │ Eliminado       ║
 * ║ Lógica hardcoded           │ Esparcida  │ Aislada   │ En Services     ║
 * ╚═══════════════════════════════════════════════════════════════════════╝
 *
 * BENEFICIOS:
 * ✅ Controller más limpio y fácil de leer
 * ✅ Lógica de negocio testeable de forma aislada
 * ✅ Services reutilizables en otros contextos
 * ✅ Más fácil añadir funcionalidad nueva
 * ✅ Tests siguen pasando (red de seguridad funcionó)
 *
 * SIGUIENTE FASE (03):
 * - Aplicar Strategy Pattern para Shipping y Descuentos
 * - Implementar Repository Pattern apropiado
 * - Añadir Observer Pattern para eventos
 */
