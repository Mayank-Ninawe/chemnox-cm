import { useState } from 'react';
import { Text } from 'react-native';
import { useInfiniteQuery, useQuery } from '@tanstack/react-query';
import { api } from '../api/client';
import { AppButton, Badge, Card, EmptyState, Field, LoadingBlock, Row, Screen } from '../components/ui';
import { colors } from '../theme/theme';
import type { Product, ProductBatch } from '../types';

const PAGE_SIZE = 50;

function hasPrice(product: Product) {
  const num = Number(product.price);
  return product.price !== null && product.price !== undefined && product.price !== '' && !Number.isNaN(num) && num > 0;
}

export function ProductsScreen() {
  const [query, setQuery] = useState('');
  const [selectedProductId, setSelectedProductId] = useState<number | null>(null);
  const trimmed = query.trim();
  const isSearching = trimmed.length > 1;

  const products = useInfiniteQuery({
    queryKey: ['products', 'paged'],
    queryFn: ({ pageParam, signal }) => api.productsPage(pageParam, PAGE_SIZE, signal),
    initialPageParam: 1,
    getNextPageParam: (lastPage, allPages) => {
      const loaded = allPages.reduce((sum, p) => sum + p.products.length, 0);
      return loaded < lastPage.total ? lastPage.page + 1 : undefined;
    },
  });
  const search = useQuery({
    queryKey: ['products', 'search', trimmed],
    queryFn: ({ signal }) => api.searchProducts(trimmed, signal),
    enabled: isSearching,
  });
  const batches = useQuery({
    queryKey: ['batches', selectedProductId],
    queryFn: () => api.batchDetails(selectedProductId!),
    enabled: !!selectedProductId,
  });

  const allProducts = products.data?.pages.flatMap((page) => page.products) ?? [];
  const total = products.data?.pages[0]?.total;
  const visible = isSearching ? search.data?.products : allProducts;

  if (selectedProductId) {
    const product = visible?.find((p) => p.id === selectedProductId)
      ?? allProducts.find((p) => p.id === selectedProductId);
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
    <Screen
      title="Products"
      subtitle={total !== undefined ? `${total} ${total === 1 ? 'product' : 'products'} in catalog.` : 'Search catalog and view traceability.'}
    >
      <Field label="Search" value={query} onChangeText={setQuery} placeholder="Product name, SKU, or GTIN" />
      {(products.isLoading || (isSearching && search.isLoading)) ? <LoadingBlock /> : null}
      {visible?.length === 0 && !(products.isLoading || search.isLoading) ? <EmptyState title="No products found" /> : null}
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
          {product.description ? (
            <Text style={{ color: colors.muted }} numberOfLines={2}>{product.description}</Text>
          ) : null}
          {hasPrice(product) ? (
            <Text style={{ color: colors.ink, fontWeight: '800', fontSize: 16 }}>₹{product.price}</Text>
          ) : (
            <Badge label="Price not set" tone="warning" />
          )}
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
      {!isSearching && products.hasNextPage ? (
        <AppButton
          label={products.isFetchingNextPage ? 'Loading more...' : 'Load more products'}
          onPress={() => products.fetchNextPage()}
          loading={products.isFetchingNextPage}
          variant="secondary"
        />
      ) : null}
      <AppButton label="Refresh" onPress={() => products.refetch()} variant="ghost" />
    </Screen>
  );
}
