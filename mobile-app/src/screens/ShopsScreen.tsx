import { useState } from 'react';
import { Text } from 'react-native';
import * as Location from 'expo-location';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { api } from '../api/client';
import { AppButton, Card, EmptyState, Field, LoadingBlock, Row, Screen } from '../components/ui';
import { colors } from '../theme/theme';

async function locate() {
  const permission = await Location.requestForegroundPermissionsAsync();
  if (permission.status !== 'granted') throw new Error('Location permission is required');
  const current = await Location.getCurrentPositionAsync({ accuracy: Location.Accuracy.Balanced });
  return current.coords;
}

export function ShopsScreen() {
  const queryClient = useQueryClient();
  const shops = useQuery({ queryKey: ['shops'], queryFn: api.shops });
  const [name, setName] = useState('');
  const [mobile, setMobile] = useState('');
  const [address, setAddress] = useState('');
  const [visitId, setVisitId] = useState<number | null>(null);
  const [message, setMessage] = useState<string | null>(null);
  const [checkingShopId, setCheckingShopId] = useState<number | null>(null);

  const create = useMutation({
    mutationFn: async () => api.createShop({ name, mobile, address }),
    onSuccess: () => {
      setName('');
      setMobile('');
      setAddress('');
      queryClient.invalidateQueries({ queryKey: ['shops'] });
    },
  });

  const checkIn = useMutation({
    mutationFn: async (shopId: number) => {
      setCheckingShopId(shopId);
      const coords = await locate();
      return api.checkIn({ shop_id: shopId, latitude: coords.latitude, longitude: coords.longitude });
    },
    onSuccess: (data) => {
      setVisitId(data.visit_id);
      setMessage(`Checked in. Visit #${data.visit_id}`);
    },
    onError: (err) => setMessage(err instanceof Error ? err.message : 'Check-in failed'),
    onSettled: () => setCheckingShopId(null),
  });

  const checkOut = useMutation({
    mutationFn: async () => {
      if (!visitId) throw new Error('No active visit id');
      const coords = await locate();
      return api.checkOut({ visit_id: visitId, latitude: coords.latitude, longitude: coords.longitude });
    },
    onSuccess: () => {
      setMessage('Checked out successfully');
      setVisitId(null);
    },
    onError: (err) => setMessage(err instanceof Error ? err.message : 'Check-out failed'),
  });

  return (
    <Screen title="Shops" subtitle="Create dealers/shops and record field visits.">
      <Card>
        <Text style={{ color: colors.ink, fontWeight: '900', fontSize: 16 }}>New shop</Text>
        <Field label="Shop name" value={name} onChangeText={setName} />
        <Field label="Mobile" keyboardType="phone-pad" value={mobile} onChangeText={setMobile} />
        <Field label="Address" value={address} onChangeText={setAddress} multiline />
        <AppButton label="Save shop" onPress={() => create.mutate()} loading={create.isPending} disabled={!name} />
        {create.error ? <Text style={{ color: colors.danger }}>{create.error instanceof Error ? create.error.message : 'Save failed'}</Text> : null}
      </Card>
      {message ? <Text style={{ color: colors.primary }}>{message}</Text> : null}
      {visitId ? <AppButton label="Check out active visit" onPress={() => checkOut.mutate()} loading={checkOut.isPending} variant="danger" /> : null}
      {shops.isLoading ? <LoadingBlock /> : null}
      {shops.data?.shops.length === 0 ? <EmptyState title="No active shops" /> : null}
      {shops.data?.shops.map((shop) => (
        <Card key={shop.id}>
          <Text style={{ color: colors.ink, fontWeight: '900', fontSize: 16 }}>{shop.name}</Text>
          <Text style={{ color: colors.muted }}>{shop.mobile || 'No mobile'} · {shop.address || 'No address'}</Text>
          <Row>
            <AppButton label="Check in" onPress={() => checkIn.mutate(shop.id)} loading={checkIn.isPending && checkingShopId === shop.id} variant="secondary" disabled={!!visitId} />
          </Row>
        </Card>
      ))}
    </Screen>
  );
}
