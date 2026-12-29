<?php

namespace Tests\Feature\M1;

use App\Domain\Catalog\CategoryService;
use App\Exceptions\DomainException;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_tree_is_cached_and_invalidated_on_changes(): void
    {
        $admin = Admin::factory()->create();
        $service = app(CategoryService::class);

        $parent = $service->create($admin, ['name' => 'Elektronik', 'sort_order' => 1]);
        $child = $service->create($admin, ['name' => 'Handphone', 'parent_id' => $parent->id]);
        $inactive = $service->create($admin, ['name' => 'Arsip', 'is_active' => false]);

        $tree = $service->getActiveTree();
        $this->assertCount(1, $tree);
        $this->assertSame($parent->id, $tree->first()->id);
        $this->assertCount(1, $tree->first()->children);
        $this->assertSame($child->id, $tree->first()->children->first()->id);

        $service->create($admin, ['name' => 'Fashion', 'sort_order' => 2]);
        $this->assertCount(2, $service->getActiveTree());

        $service->update($admin, $inactive, ['is_active' => true]);
        $this->assertCount(3, $service->getActiveTree());

        $service->delete($admin, $parent);
        $reloaded = $service->getActiveTree();
        $this->assertCount(3, $reloaded);
        $this->assertNull(Category::find($parent->id));
        $this->assertNull(Category::find($child->id)->parent_id);

        $this->assertSame(6, AuditLog::whereIn('action', ['category.created', 'category.updated', 'category.deleted'])->count());
    }

    public function test_circular_parent_is_rejected(): void
    {
        $admin = Admin::factory()->create();
        $service = app(CategoryService::class);

        $parent = $service->create($admin, ['name' => 'Induk']);
        $child = $service->create($admin, ['name' => 'Anak', 'parent_id' => $parent->id]);
        $grandchild = $service->create($admin, ['name' => 'Cucu', 'parent_id' => $child->id]);

        try {
            $service->update($admin, $parent, ['parent_id' => $parent->id]);
            $this->fail('Self parenting seharusnya ditolak.');
        } catch (DomainException) {
            $this->assertTrue(true);
        }

        try {
            $service->update($admin, $parent, ['parent_id' => $grandchild->id]);
            $this->fail('Circular parenting seharusnya ditolak.');
        } catch (DomainException) {
            $this->assertTrue(true);
        }

        $moved = $service->update($admin, $grandchild, ['parent_id' => $parent->id]);
        $this->assertSame($parent->id, $moved->parent_id);
    }

    public function test_commission_rate_and_slug_are_validated(): void
    {
        $admin = Admin::factory()->create();
        $service = app(CategoryService::class);

        $first = $service->create($admin, ['name' => 'Elektronik', 'commission_rate' => 12.5]);
        $second = $service->create($admin, ['name' => 'Elektronik']);

        $this->assertSame('12.50', $first->commission_rate);
        $this->assertSame('elektronik', $first->slug);
        $this->assertSame('elektronik-2', $second->slug);

        $updated = $service->update($admin, $first, ['commission_rate' => 5]);
        $this->assertSame('5.00', $updated->commission_rate);

        $cleared = $service->update($admin, $first, ['commission_rate' => null]);
        $this->assertNull($cleared->commission_rate);

        $this->expectException(DomainException::class);
        $service->create($admin, ['name' => 'Invalid', 'commission_rate' => 101]);
    }
}
