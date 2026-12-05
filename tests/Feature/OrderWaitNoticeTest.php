<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderWaitNotice;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * « Prévenir le client » : l'admin ou un gestionnaire autorisé envoie au client
 * un message « merci de patienter » depuis la fiche de sa commande.
 */
class OrderWaitNoticeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        // Compte propriétaire des boutiques ASSO (périmètre des gestionnaires).
        $this->admin = User::factory()->create(['email' => 'admin@asso.com', 'role' => 'admin']);
    }

    private function manager(array $permissions): User
    {
        return User::factory()->create([
            'role' => 'product_manager', 'roles' => ['product_manager'], 'admin_permissions' => $permissions,
        ]);
    }

    private function orderFor(User $seller, array $attributes = []): Order
    {
        $product = Product::create([
            'user_id' => $seller->id,
            'category_id' => Category::create(['name' => 'Maison', 'slug' => 'maison-' . uniqid()])->id,
            'name' => 'Produit', 'slug' => 'produit-' . uniqid(), 'price' => 1000,
            'stock' => 10, 'currency' => 'XAF', 'status' => 'active',
        ]);
        $order = Order::create($attributes + [
            'user_id' => User::factory()->create()->id,
            'status' => 'preparing', 'payment_status' => 'paid', 'has_local_products' => true,
            'subtotal' => 1000, 'delivery_fee' => 0, 'total' => 1000,
        ]);
        $order->items()->create([
            'product_id' => $product->id, 'seller_id' => $seller->id,
            'quantity' => 1, 'unit_price' => 1000, 'total_price' => 1000,
        ]);

        return $order;
    }

    public function test_admin_notifies_the_buyer_and_the_send_is_logged(): void
    {
        $order = $this->orderFor(User::factory()->create());

        $this->actingAs($this->admin)
            ->from(route('admin.local-orders.show', $order))
            ->post(route('admin.local-orders.wait-notice', $order), [
                'template' => 'preparing', 'note' => 'Livraison prévue jeudi.',
            ])
            ->assertRedirect(route('admin.local-orders.show', $order))
            ->assertSessionHas('success');

        $notification = Notification::where('user_id', $order->user_id)->sole();
        $this->assertSame('order_update', $notification->type);
        $this->assertStringContainsString($order->order_number, $notification->title);
        $this->assertSame(
            'Votre commande est en préparation, merci de patienter un peu. Livraison prévue jeudi.',
            $notification->body
        );
        $this->assertSame((string) $order->id, (string) $notification->data['order_id']);

        $notice = OrderWaitNotice::sole();
        $this->assertSame($this->admin->id, $notice->sent_by);
        $this->assertSame('preparing', $notice->template);
        $this->assertSame('preparing', $notice->step);
        $this->assertSame($notification->id, $notice->notification_id);

        // L'historique s'affiche sur la fiche.
        $this->actingAs($this->admin)->get(route('admin.local-orders.show', $order))
            ->assertOk()
            ->assertSee('Prévenir le client')
            ->assertSee('Déjà envoyés (1)')
            ->assertSee('Livraison prévue jeudi.');
    }

    public function test_the_same_message_can_be_sent_again_without_any_frequency_limit(): void
    {
        $order = $this->orderFor(User::factory()->create());

        foreach ([1, 2, 3] as $_) {
            $this->actingAs($this->admin)
                ->post(route('admin.local-orders.wait-notice', $order), ['template' => 'on_the_way'])
                ->assertSessionHas('success');
        }

        $this->assertSame(3, OrderWaitNotice::count());
        $this->assertSame(3, Notification::where('user_id', $order->user_id)->count());
    }

    public function test_message_follows_the_buyer_language(): void
    {
        $order = $this->orderFor(User::factory()->create());
        $order->user->forceFill(['locale' => 'en'])->save();

        $this->actingAs($this->admin)
            ->post(route('admin.local-orders.wait-notice', $order), ['template' => 'carrier_delay']);

        $notification = Notification::where('user_id', $order->user_id)->sole();
        // Texte enregistré (celui du push) ; l'affichage dans l'app suit ensuite sa langue.
        $this->assertSame(
            'A slight delay with the carrier or at customs, we are tracking your parcel.',
            $notification->getRawOriginal('body')
        );
    }

    public function test_manager_needs_the_section_permission_and_stays_within_asso_shops(): void
    {
        $assoOrder = $this->orderFor($this->admin);
        $privateOrder = $this->orderFor(User::factory()->create());

        // Sans la section « Commandes locales » : refusé.
        $this->actingAs($this->manager(['disputes']))
            ->post(route('admin.local-orders.wait-notice', $assoOrder), ['template' => 'preparing'])
            ->assertForbidden();

        $manager = $this->manager(['local_orders']);
        $this->actingAs($manager)
            ->post(route('admin.local-orders.wait-notice', $assoOrder), ['template' => 'preparing'])
            ->assertSessionHas('success');

        // Commande d'un vendeur particulier : hors de son périmètre.
        $this->actingAs($manager)
            ->post(route('admin.local-orders.wait-notice', $privateOrder), ['template' => 'preparing'])
            ->assertNotFound();

        $this->assertSame([$assoOrder->id], OrderWaitNotice::pluck('order_id')->all());
    }

    public function test_order_must_belong_to_the_section_and_template_must_exist(): void
    {
        $localOrder = $this->orderFor(User::factory()->create());

        // Pas une commande en gros : la route de cette section la refuse.
        $this->actingAs($this->admin)
            ->post(route('admin.wholesale-orders.wait-notice', $localOrder), ['template' => 'preparing'])
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->post(route('admin.local-orders.wait-notice', $localOrder), ['template' => 'inconnu'])
            ->assertSessionHasErrors('template');

        $this->assertSame(0, OrderWaitNotice::count());
    }

    public function test_the_block_shows_on_asso_and_deposit_order_pages(): void
    {
        $assoOrder = $this->orderFor($this->admin);
        $this->actingAs($this->admin)->get(route('admin.asso-orders.show', $assoOrder))
            ->assertOk()->assertSee(route('admin.asso-orders.wait-notice', $assoOrder), false);

        $deposit = $this->orderFor(User::factory()->create(), ['payment_plan' => Order::PLAN_DEPOSIT]);
        $this->actingAs($this->admin)->get(route('admin.deposit-orders.show', $deposit))
            ->assertOk()->assertSee(route('admin.deposit-orders.wait-notice', $deposit), false);
    }
}
