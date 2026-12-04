<?php
declare(strict_types=1);

namespace Tests;

use App\Repository\MenuRepository;
use App\Service\MenuService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class MenuServiceTest extends TestCase
{
    public function testAddItemTrimsNameAndAcceptsCommaPrice(): void
    {
        $menu = $this->createMock(MenuRepository::class);
        $menu->method('existsByName')->willReturn(false);
        $menu->expects($this->once())
            ->method('create')
            ->with('Лате', 70.5)
            ->willReturn(9);

        $service = new MenuService($menu);

        $this->assertSame(9, $service->addItem('  Лате ', '70,5'));
    }

    public function testDeleteItemIsNotAllowedForDishThatWasOrdered(): void
    {
        $menu = $this->createMock(MenuRepository::class);
        $menu->method('find')->willReturn(['id' => 1, 'name' => 'Еспресо', 'price' => 45.0]);
        $menu->method('isUsed')->willReturn(true);
        $menu->expects($this->never())->method('delete');

        $service = new MenuService($menu);
        $this->expectException(InvalidArgumentException::class);

        $service->deleteItem(1);
    }
}