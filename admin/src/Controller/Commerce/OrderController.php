<?php

declare(strict_types=1);

namespace App\Controller\Commerce;

use App\Entity\AdminUser;
use App\Service\Audit\AdminAuditLogger;
use App\Service\Commerce\OrderAdminLifecycleException;
use App\Service\Commerce\OrderAdminLifecycleService;
use App\Service\Commerce\OrderAdminQuery;
use Marketplace\Persistence\Entity\Order\CommerceOrder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

#[Route('/commerce/orders')]
#[IsGranted('ROLE_ADMIN')]
final class OrderController extends AbstractController
{
    public function __construct(
        private readonly OrderAdminQuery $orders,
        private readonly OrderAdminLifecycleService $lifecycle,
        private readonly AdminAuditLogger $auditLogger,
    ) {
    }

    #[Route('', name: 'admin_commerce_orders_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/commerce/orders/index.html.twig', [
            'orders' => $this->orders->listRecent(),
            'total' => $this->orders->countAll(),
        ]);
    }

    #[Route('/{id}', name: 'admin_commerce_orders_show', methods: ['GET'])]
    public function show(string $id): Response
    {
        if (!Uuid::isValid($id)) {
            throw $this->createNotFoundException();
        }

        $order = $this->orders->findById(Uuid::fromString($id));
        if ($order === null) {
            throw $this->createNotFoundException();
        }

        return $this->render('admin/commerce/orders/show.html.twig', [
            'order' => $order,
            'can_cancel' => !\in_array($order->getStatus(), ['cancelled', 'fulfilled'], true),
            'can_remove' => true,
        ]);
    }

    #[Route('/{id}/cancel', name: 'admin_commerce_orders_cancel', methods: ['POST'])]
    public function cancel(Request $request, string $id, #[CurrentUser] AdminUser $user): Response
    {
        $order = $this->resolveOrder($request, $id, 'cancel');

        try {
            $this->lifecycle->cancel($order);
        } catch (OrderAdminLifecycleException $e) {
            $this->addFlash('error', $e->getMessage());

            return $this->redirectToRoute('admin_commerce_orders_show', ['id' => $id]);
        }

        $this->auditLogger->record($user, 'commerce_order', $id, 'cancel', [
            'previousStatus' => $request->attributes->get('_order_previous_status'),
        ]);
        $this->addFlash('success', 'Order cancelled. Reserved inventory was released.');

        return $this->redirectToRoute('admin_commerce_orders_show', ['id' => $id]);
    }

    #[Route('/{id}/delete', name: 'admin_commerce_orders_delete', methods: ['POST'])]
    public function delete(Request $request, string $id, #[CurrentUser] AdminUser $user): Response
    {
        $order = $this->resolveOrder($request, $id, 'delete');
        $request->attributes->set('_order_previous_status', $order->getStatus());

        $this->lifecycle->remove($order);
        $this->auditLogger->record($user, 'commerce_order', $id, 'delete');
        $this->addFlash('success', 'Order removed.');

        return $this->redirectToRoute('admin_commerce_orders_index');
    }

    private function resolveOrder(Request $request, string $id, string $csrfAction): CommerceOrder
    {
        if (!Uuid::isValid($id)) {
            throw $this->createNotFoundException();
        }

        if (!$this->isCsrfTokenValid($csrfAction.$id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $order = $this->orders->findById(Uuid::fromString($id));
        if ($order === null) {
            throw $this->createNotFoundException();
        }

        $request->attributes->set('_order_previous_status', $order->getStatus());

        return $order;
    }
}