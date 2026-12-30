import { useState, useMemo } from 'react';
import { FlatList, Modal, Pressable, Text, TextInput, View } from 'react-native';
import { colors, spacing } from '../theme/theme';

type PickerItem = {
  id: number | string;
  label: string;
  sublabel?: string;
};

type Props = {
  visible: boolean;
  title: string;
  items: PickerItem[];
  searchPlaceholder?: string;
  onSelect: (item: PickerItem) => void;
  onClose: () => void;
  emptyMessage?: string;
};

export function PickerModal({ visible, title, items, searchPlaceholder, onSelect, onClose, emptyMessage }: Props) {
  const [query, setQuery] = useState('');

  const filtered = useMemo(() => {
    if (!query.trim()) return items;
    const q = query.toLowerCase();
    return items.filter((i) => i.label.toLowerCase().includes(q) || (i.sublabel?.toLowerCase() ?? '').includes(q));
  }, [items, query]);

  return (
    <Modal visible={visible} animationType="slide" transparent onRequestClose={onClose}>
      <View style={{ flex: 1, backgroundColor: 'rgba(0,0,0,0.4)', justifyContent: 'flex-end' }}>
        <View style={{ backgroundColor: colors.surface, borderTopLeftRadius: 16, borderTopRightRadius: 16, maxHeight: '80%', paddingBottom: 32 }}>
          <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', padding: spacing.lg, borderBottomWidth: 1, borderBottomColor: colors.line }}>
            <Text style={{ color: colors.ink, fontSize: 18, fontWeight: '800' }}>{title}</Text>
            <Pressable onPress={() => { setQuery(''); onClose(); }}>
              <Text style={{ color: colors.primary, fontWeight: '700', fontSize: 15 }}>Close</Text>
            </Pressable>
          </View>
          <TextInput
            style={{ margin: spacing.lg, minHeight: 42, borderWidth: 1, borderColor: colors.line, borderRadius: 8, paddingHorizontal: spacing.md, backgroundColor: colors.canvas, color: colors.ink, fontSize: 15 }}
            placeholder={searchPlaceholder ?? 'Search...'}
            placeholderTextColor="#94a3b8"
            autoCapitalize="none"
            autoCorrect={false}
            value={query}
            onChangeText={setQuery}
          />
          {filtered.length === 0 ? (
            <View style={{ padding: spacing.xl, alignItems: 'center' }}>
              <Text style={{ color: colors.muted }}>{emptyMessage ?? 'No items found'}</Text>
            </View>
          ) : (
            <FlatList
              data={filtered}
              keyExtractor={(item) => String(item.id)}
              keyboardShouldPersistTaps="handled"
              style={{ maxHeight: 400 }}
              renderItem={({ item }) => (
                <Pressable
                  onPress={() => { setQuery(''); onSelect(item); }}
                  style={({ pressed }) => [
                    { paddingHorizontal: spacing.lg, paddingVertical: spacing.md, borderBottomWidth: 1, borderBottomColor: colors.line, backgroundColor: pressed ? colors.canvas : colors.surface },
                  ]}
                >
                  <Text style={{ color: colors.ink, fontWeight: '700', fontSize: 15 }}>{item.label}</Text>
                  {item.sublabel ? <Text style={{ color: colors.muted, fontSize: 12, marginTop: 2 }}>{item.sublabel}</Text> : null}
                </Pressable>
              )}
            />
          )}
        </View>
      </View>
    </Modal>
  );
}
