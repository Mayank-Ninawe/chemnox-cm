import { useMemo, useState } from 'react';
import { ScrollView, Text, View } from 'react-native';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { api } from '../api/client';
import { AppButton, Card, EmptyState, Field, LoadingBlock, Row, Screen } from '../components/ui';
import { PickerModal } from '../components/PickerModal';
import { colors, spacing } from '../theme/theme';

const PAYMENT_MODES = ['cash', 'upi', 'bank_transfer'] as const;

export function PaymentsScreen() {
  const queryClient = useQueryClient();
  const orders = useQuery({ queryKey: ['orders'], queryFn: api.orders });
  const shops = useQuery({ queryKey: ['shops'], queryFn: api.shops });

  const [shopId, setShopId] = useState<number | null>(null);
  const [shopModal, setShopModal] = useState(false);
  const [orderId, setOrderId] = useState<number | null>(null);
  const [orderModal, setOrderModal] = useState(false);
  const [amount, setAmount] = useState('');
  const [mode, setMode] = useState<string>('cash');
  const [refNo, setRefNo] = useState('');
  const [paymentDate, setPaymentDate] = useState(new Date().toISOString().slice(0, 10));
  const [notes, setNotes] = useState('');
  const [errors, setErrors] = useState<string[]>([]);

  const shopItems = useMemo(
    () => (shops.data?.shops ?? []).map((s) => ({ id: s.id, label: s.name ?? `Shop #${s.id}`, sublabel: s.address ?? '' })),
    [shops.data?.shops]
  );
  const selectedOrder = (orders.data?.orders ?? []).find((o) => o.id === orderId);
  const effectiveShopId = shopId ?? selectedOrder?.shop_id ?? null;
  const selectedShop = shopItems.find((s) => s.id === effectiveShopId);
  const filteredOrders = shopId ? (orders.data?.orders ?? []).filter((o) => o.shop_id === shopId) : (orders.data?.orders ?? []);
  const orderItems = useMemo(
    () => filteredOrders.map((o) => {
      const shop = shopItems.find((s) => s.id === o.shop_id);

      return {
        id: o.id,
        label: `#${o.increment_id ?? o.id} - Rs. ${o.grand_total ?? 0}`,
        sublabel: `${o.status_label ?? o.status}${shop ? ` - ${shop.label}` : o.shop_id ? ` - Shop #${o.shop_id}` : ' - No shop linked'}`,
      };
    }),
    [filteredOrders, shopItems]
  );

  const create = useMutation({
    mutationFn: () => {
      const submitShopId = shopId ?? selectedOrder?.shop_id ?? null;
      if (!submitShopId) throw new Error('Select a shop');

      return api.createPayment({
        ...(orderId ? { order_id: orderId } : {}),
        shop_id: submitShopId,
        amount: parseFloat(amount), payment_mode: mode,
        reference_no: refNo || undefined, payment_date: paymentDate,
        notes: notes || undefined,
      });
    },
    onSuccess: () => {
      setOrderId(null); setShopId(null); setAmount(''); setRefNo(''); setNotes('');
      setPaymentDate(new Date().toISOString().slice(0, 10)); setErrors([]);
      queryClient.invalidateQueries({ queryKey: ['orders'] });
      queryClient.invalidateQueries({ queryKey: ['payments'] });
    },
    onError: (err: Error) => setErrors([err.message]),
  });

  const canSubmit = !!(effectiveShopId && amount && paymentDate && !create.isPending);
  const disableReason = !effectiveShopId ? 'Select a shop'
    : !amount ? 'Enter amount'
    : '';

  return (
    <Screen title="Payments" subtitle="Record a payment against an order.">
      <PickerModal
        visible={shopModal} title="Select Shop"
        items={shopItems} searchPlaceholder="Search shops..."
        emptyMessage="No shops found. Create or check in to a shop first."
        onSelect={(item) => {
          const nextShopId = Number(item.id);
          setShopId(nextShopId);
          setShopModal(false);
          if (selectedOrder?.shop_id && Number(selectedOrder.shop_id) !== nextShopId) setOrderId(null);
        }}
        onClose={() => setShopModal(false)}
      />
      <PickerModal
        visible={orderModal} title="Select Order"
        items={orderItems} searchPlaceholder="Search orders..."
        emptyMessage={shopId ? 'No orders for this shop.' : 'No orders available.'}
        onSelect={(item) => {
          const order = (orders.data?.orders ?? []).find((o) => o.id === Number(item.id));
          setOrderId(Number(item.id));
          setShopId(order?.shop_id ?? null);
          setOrderModal(false);
        }}
        onClose={() => setOrderModal(false)}
      />

      <ScrollView keyboardShouldPersistTaps="handled">
        <Card>
          <Field label="Order (optional)" value={selectedOrder ? `#${selectedOrder.increment_id ?? selectedOrder.id}` : ''} onPress={() => setOrderModal(true)} placeholder="Tap to select order if collecting against one" editable={false} />
          <Field label="Shop *" value={selectedShop?.label ?? ''} onPress={() => setShopModal(true)} placeholder="Auto-filled from order, or tap to filter orders" editable={false} />
          <Row>
            <AppButton label="Clear shop filter" onPress={() => setShopId(null)} variant="ghost" disabled={!shopId} />
            <AppButton label="Clear order" onPress={() => setOrderId(null)} variant="ghost" disabled={!orderId} />
            <AppButton label="Clear all" onPress={() => { setOrderId(null); setShopId(null); }} variant="ghost" disabled={!orderId && !shopId} />
          </Row>
          <Field label="Amount *" value={amount} onChangeText={setAmount} placeholder="0.00" keyboardType="numeric" />
          <Text style={{ color: colors.ink, fontWeight: '700', fontSize: 13, marginTop: 8, marginBottom: 4 }}>Payment Mode *</Text>
          <Row>{PAYMENT_MODES.map((m) => (<AppButton key={m} label={m} onPress={() => setMode(m)} variant={mode === m ? 'primary' : 'ghost'} />))}</Row>
          <Field label="Reference No" value={refNo} onChangeText={setRefNo} placeholder="Optional (UPI ref, bank ref)" />
          <Field label="Payment Date *" value={paymentDate} onChangeText={setPaymentDate} placeholder="YYYY-MM-DD" />
          <Field label="Notes" value={notes} onChangeText={setNotes} multiline placeholder="Optional notes" />
          <AppButton
            label={disableReason ? `Disabled: ${disableReason}` : `Record Payment (₹${amount || '0'})`}
            onPress={() => { setErrors([]); create.mutate(); }}
            loading={create.isPending}
            disabled={!canSubmit}
          />
          {errors.length > 0 ? (
            <View style={{ marginTop: 8 }}>
              {errors.map((e, i) => (
                <Text key={i} style={{ color: colors.danger }}>
                  {e === 'Shop not found' ? 'Check in to this shop from the Shops screen before collecting payment.' : e}
                </Text>
              ))}
            </View>
          ) : null}
          {orderId && effectiveShopId ? <Text style={{ color: colors.muted, fontSize: 12 }}>Payment is allowed after the field officer has checked in to this shop.</Text> : null}
        </Card>
        {shops.isLoading || orders.isLoading ? <LoadingBlock label="Loading shops & orders..." /> : null}
      </ScrollView>
    </Screen>
  );
}
