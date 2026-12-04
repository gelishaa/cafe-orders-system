<?php
declare(strict_types=1);

namespace Tests;

use App\Repository\MenuRepository;
use App\Repository\OrderRepository;
use App\Service\OrderService;
use InvalidArgumentException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class OrderServiceTest extends TestCase
{
    private MockObject $menu;
    private MockObject $orders;
    private OrderService $service;

    protected function setUp(): void
    {
        $this->menu = $this->createMock(MenuRepository::class);
        $this->menu->method('all')->willReturn([
            ['id' => 1, 'name' => 'Еспресо', 'price' => 45.0],
            ['id' => 2, 'name' => 'Круасан', 'price' => 50.0],
        ]);
        $this->orders = $this->createMock(OrderRepository::class);
        $this->service = new OrderService($this->menu, $this->orders);
    }

    public function testCreateOrderUsesMenuPricesAndIgnoresZeroQuantity(): void
    {
        $this->orders->expects($this->once())
            ->method('create')
            ->with(3, [
                ['menu_item_id' => 1, 'quantity' => 2, 'price' => 45.0],
                ['menu_item_id' => 2, 'quantity' => 1, 'price' => 50.0],
            ])
            ->willReturn(7);

        $id = $this->service->createOrder(3, [1 => '2', 2 => '1', 3 => '0']);

        $this->assertSame(7, $id);
    }

    public function testCreateOrderRejectsInvalidTableNumber(): void
    {
        $this->orders->expects($this->never())->method('create');
        $this->expectException(InvalidArgumentException::class);

        $this->service->createOrder(0, [1 => 1]);
    }

    public function testCreateOrderRejectsEmptyOrder(): void
    {
        $this->orders->expects($this->never())->method('create');
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Додайте хоча б одну страву');

        $this->service->createOrder(1, [1 => 0, 2 => 0]);
    }

    public function testUpdateOrderRejectsOrderThatIsAlreadyPreparing(): void
    {
        $this->orders->method('findStatus')->with(5)->willReturn('preparing');
        $this->orders->expects($this->never())->method('update');
        $this->expectException(InvalidArgumentException::class);

        $this->service->updateOrder(5, 2, [1 => 1]);
    }

    public function testAdvanceStatusMovesOrderToNextStatus(): void
    {
        $this->orders->method('findStatus')->willReturn('new');
        $this->orders->expects($this->once())
            ->method('updateStatus')
            ->with(5, 'new', 'preparing')
            ->willReturn(true);

        $this->assertTrue($this->service->advanceStatus(5));
    }

    public function testCancelOrderIsNotAllowedForPaidOrder(): void
    {
        $this->orders->method('findStatus')->willReturn('paid');
        $this->orders->expects($this->never())->method('delete');

        $this->assertFalse($this->service->cancelOrder(5));
    }

    public function testPayTableIsNotAllowedWhileOrdersAreUnfinished(): void
    {
        $this->orders->method('countUnfinished')->with(4)->willReturn(2);
        $this->orders->expects($this->never())->method('markTablePaid');

        $this->assertFalse($this->service->payTable(4));
    }

    public function testDishRankingGivesSamePlaceToEqualDishes(): void
    {
        $this->orders->method('dishRanking')->willReturn([
            ['id' => 1, 'name' => 'Лате', 'portions' => '10', 'revenue' => '700.00'],
            ['id' => 2, 'name' => 'Капучино', 'portions' => '10', 'revenue' => '700.00'],
            ['id' => 3, 'name' => 'Чай', 'portions' => '4', 'revenue' => '160.00'],
        ]);

        $ranking = $this->service->getDishRanking(['from' => '', 'to' => '']);

        $this->assertSame([1, 1, 3], array_column($ranking, 'place'));
    }
}