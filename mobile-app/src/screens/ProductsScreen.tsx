import { useState } from 'react';
import { Text, View } from 'react-native';
import { useQuery } from '@tanstack/react-query';
import { api } from '../api/client';
import { AppButton, Badge, Card, EmptyState, Field, LoadingBlock, Row, Screen } from '../components/ui';
import { colors } from '../theme/theme';
import type { ProductBatch } from '../types';

export function ProductsScreen() {
  const [query, setQuery] = useState('');
  const [selectedProductId, setSelectedProductId] = useState<number | null>(null);
  const products = useQuery({ queryKey: ['products'], queryFn: api.products });
  const search = useQuery({
    queryKey: ['products', 'search', query],
    queryFn: () => api.searchProducts(query),
    enabled: query.trim().length > 1,
  });
  const batches = useQuery({
    queryKey: ['batches', selectedProductId],
    queryFn: () => api.batchDetails(selectedProductId!),
    enabled: !!selectedProductId,
  });

  const visible = query.trim().length > 1 ? search.data?.products : products.data?.products;

  if (selectedProductId) {
    const product = products.data?.products.find((p) => p.id === selectedProductId);
    return (
      <Screen title={product?.name ?? 'Product'} subtitle={`SKU: ${product?.sku ?? ''}`}>
        {batches.isLoading ? <LoadingBlock label="Loading batch details..." /> : null}
        {batches.data?.batches.length === 0 ? <EmptyState title="No batches found" message="This product has no traceability records." /> : null}
        {batches.data?.batches.map((batch: ProductBatch) => (
          <Card key={batch.id}>
            <Row>
              <Badge label={batch.status ?? 'unknown'} tone={batch.status === 'active' ? 'success' : 'neutral'} />
              <Text style={{ color: colors.ink, fontWeight: '900' }}>{batch.batch_code}</Text>
            </Row>
            {batch.manufacturer_date ? <Text style={{ color: colors.muted }}>Mfg: {batch.manufacturer_date}</Text> : null}
            {batch.expiry_date ? <Text style={{ color: colors.muted }}>Exp: {batch.expiry_date}</Text> : null}
            {batch.mrp ? <Text style={{ color: colors.ink, fontWeight: '800' }}>MRP: ₹{batch.mrp}</Text> : null}
            {batch.quantity ? <Text style={{ color: colors.muted }}>Qty: {batch.quantity}</Text> : null}
          </Card>
        ))}
        <AppButton label="Back to products" onPress={() => setSelectedProductId(null)} variant="ghost" />
      </Screen>
    );
  }

  return (
    <Screen title="Products" subtitle="Search catalog and view traceability.">
      <Field label="Search" value={query} onChangeText={setQuery} placeholder="Product name, SKU, or GTIN" />
      {(products.isLoading || search.isLoading) ? <LoadingBlock /> : null}
      {visible?.length === 0 ? <EmptyState title="No products found" /> : null}
      {visible?.map((product) => (
        <Card key={product.id}>
          {product.image ? (
            <Text style={{ color: colors.muted }}>[Image]</Text>
          ) : null}
          <Text style={{ color: colors.ink, fontSize: 17, fontWeight: '900' }}>{product.name}</Text>
          <Row>
            <Text style={{ color: colors.muted }}>SKU: {product.sku}</Text>
            <Badge label={`Stock: ${product.stock ?? 0}`} tone={(product.stock ?? 0) > 0 ? 'success' : 'danger'} />
          </Row>
          <Text style={{ color: colors.ink, fontWeight: '800', fontSize: 16 }}>₹{product.price ?? 0}</Text>
          <Row>
            <AppButton label="View batches" onPress={() => setSelectedProductId(product.id)} variant="secondary" />
            <AppButton
              label="Scan GTIN"
              onPress={() => setQuery(product.sku)}
              variant="ghost"
            />
          </Row>
        </Card>
      ))}
      <AppButton label="Refresh" onPress={() => products.refetch()} variant="ghost" />
    </Screen>
  );
}
